-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Tabla de Miembros
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar datos de ejemplo para tipos de membresía
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

-- Insertar datos de ejemplo
INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description) VALUES
    ('Yoga Matutino', 'Ana Martínez', '08:00:00', 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', '18:00:00', 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', '10:00:00', 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
ON CONFLICT DO NOTHING;


-- =====================================================================
-- MÓDULOS NUEVOS: Servicios, Casilleros, Rutinas, Dieta, Accesos, Productos
-- Todo es idempotente (IF NOT EXISTS / ON CONFLICT) para poder re-ejecutar.
-- =====================================================================

-- Módulo Servicios
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Módulo Casilleros (ocupado = member_id no nulo)
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    number VARCHAR(10) NOT NULL UNIQUE,
    location VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'maintenance')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    assigned_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Un miembro solo puede tener un casillero a la vez
CREATE UNIQUE INDEX IF NOT EXISTS uq_lockers_member ON lockers(member_id) WHERE member_id IS NOT NULL;

-- Módulo Rutinas de ejercicios
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(100) NOT NULL,
    level VARCHAR(20) NOT NULL DEFAULT 'beginner' CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    exercise_name VARCHAR(100) NOT NULL,
    sets INTEGER NOT NULL CHECK (sets > 0),
    reps INTEGER NOT NULL CHECK (reps > 0),
    rest_seconds INTEGER NOT NULL DEFAULT 60 CHECK (rest_seconds >= 0),
    notes TEXT
);

-- Módulo Alimentación: dieta semanal
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    meal_type VARCHAR(20) NOT NULL CHECK (meal_type IN ('breakfast', 'snack_am', 'lunch', 'snack_pm', 'dinner')),
    description VARCHAR(255) NOT NULL,
    calories INTEGER CHECK (calories >= 0),
    UNIQUE (plan_id, day_of_week, meal_type)
);

-- Módulo Accesos (control de entrada/salida; se registran también los denegados)
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    check_in TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    check_out TIMESTAMP,
    method VARCHAR(20) NOT NULL DEFAULT 'manual' CHECK (method IN ('manual', 'card', 'qr')),
    granted BOOLEAN NOT NULL DEFAULT TRUE,
    deny_reason VARCHAR(100),
    CHECK (check_out IS NULL OR check_out >= check_in)
);
-- Un miembro no puede tener dos entradas abiertas a la vez
CREATE UNIQUE INDEX IF NOT EXISTS uq_access_open ON access_logs(member_id) WHERE check_out IS NULL AND granted;
CREATE INDEX IF NOT EXISTS idx_access_check_in ON access_logs(check_in DESC);

-- Módulo Productos del gimnasio
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Datos de ejemplo
INSERT INTO services (name, description, price, duration_minutes) VALUES
    ('Entrenamiento personalizado', 'Sesión 1 a 1 con entrenador', 25.00, 60),
    ('Evaluación nutricional', 'Medición corporal y plan inicial', 20.00, 45),
    ('Masaje deportivo', 'Recuperación muscular', 30.00, 30)
ON CONFLICT (name) DO NOTHING;

INSERT INTO lockers (number, location) VALUES
    ('A-01', 'Vestidor hombres'), ('A-02', 'Vestidor hombres'),
    ('B-01', 'Vestidor mujeres'), ('B-02', 'Vestidor mujeres')
ON CONFLICT (number) DO NOTHING;

INSERT INTO products (name, category, description, price, stock, min_stock) VALUES
    ('Proteína Whey 2lb', 'Suplementos', 'Proteína de suero sabor vainilla', 45.00, 20, 5),
    ('Botella deportiva 750ml', 'Accesorios', 'Botella libre de BPA', 8.50, 40, 10),
    ('Guantes de entrenamiento', 'Accesorios', 'Guantes con soporte de muñeca', 12.00, 3, 5)
ON CONFLICT (name) DO NOTHING;

INSERT INTO routines (name, goal, level, description)
SELECT 'Full Body Principiante', 'Acondicionamiento general', 'beginner', 'Rutina de 3 días para empezar'
WHERE NOT EXISTS (SELECT 1 FROM routines WHERE name = 'Full Body Principiante');

INSERT INTO routine_exercises (routine_id, day_of_week, exercise_name, sets, reps, rest_seconds)
SELECT r.id, v.d, v.e, v.s, v.r, 60
FROM routines r,
     (VALUES (1, 'Sentadillas', 3, 12), (1, 'Press de banca', 3, 10), (3, 'Peso muerto', 3, 8), (5, 'Remo con barra', 3, 10)) AS v(d, e, s, r)
WHERE r.name = 'Full Body Principiante'
  AND NOT EXISTS (SELECT 1 FROM routine_exercises x WHERE x.routine_id = r.id);

-- Un pago vigente de ejemplo para que el módulo de Accesos permita el ingreso de Juan
INSERT INTO payments (member_id, membership_type_id, amount, payment_date, payment_method)
SELECT m.id, t.id, t.price, CURRENT_DATE, 'cash'
FROM members m, membership_types t
WHERE m.email = 'juan.perez@email.com' AND t.name = 'Mensual'
  AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.member_id = m.id);
