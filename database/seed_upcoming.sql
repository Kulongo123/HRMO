-- ============================================================
-- Additional seed employees whose eligibility falls within
-- the next 12 months (2026-05-28 to 2027-05-28).
-- Run this AFTER seed.sql.
-- ============================================================

USE hrmo_db;

-- ─── Mandatory upcoming: turns 65 within 12 months ───────────
-- DOB between 1961-05-29 and 1962-05-28 → turns 65 in 2026-2027
-- DOE after 2011-05-28 so 15-yr service date hasn't passed yet
INSERT INTO employees (employee_id, first_name, last_name, middle_name, date_of_birth, date_of_employment, position, department_id, employment_status, created_by) VALUES
('EMP-051','Andres',   'Villafuerte','Reyes',  '1961-07-15','2012-03-01','Administrative Officer IV',1,'active',1),
('EMP-052','Beatriz',  'Magsaysay',  'Santos', '1961-09-22','2012-05-15','Budget Officer III',3,       'active',1),
('EMP-053','Cesar',    'Bonifacio',  'Cruz',   '1961-11-30','2012-07-10','Engineer III',4,             'active',1),
('EMP-054','Dolores',  'Rizal',      'Lim',    '1962-02-14','2012-09-20','Nurse III',5,                'active',1),
('EMP-055','Eduardo',  'Mabini',     'Garcia', '1962-04-05','2012-11-01','Records Officer III',2,      'active',1),

-- ─── Optional upcoming by age: turns 60 within 12 months ─────
-- DOB between 1966-05-29 and 1967-05-28 → turns 60 in 2026-2027
-- DOE after 2011-05-28 so 15-yr service date hasn't passed yet
('EMP-056','Felisa',   'Aguinaldo',  'Torres', '1966-06-12','2012-01-01','Administrative Aide V',1,   'active',1),
('EMP-057','Genaro',   'Del Pilar',  'Flores', '1966-08-25','2012-02-15','Accountant II',3,           'active',1),
('EMP-058','Helena',   'Silang',     'Reyes',  '1966-10-03','2012-04-01','Health Officer I',5,        'active',1),
('EMP-059','Isidro',   'Lapu-Lapu',  'Cruz',   '1967-01-18','2012-06-10','Draftsman III',4,           'active',1),
('EMP-060','Josefina', 'Luna',       'Santos', '1967-03-30','2012-08-20','HR Officer I',2,            'active',1),

-- ─── Optional upcoming by service: hits 15 years within 12 months
-- DOE between 2011-05-29 and 2012-05-28 → 15-yr date in 2026-2027
-- Age < 60 so age threshold hasn't been hit
('EMP-061','Kristoffer','Burgos',    'Lim',    '1990-04-10','2011-06-15','Administrative Aide II',1,  'active',1),
('EMP-062','Lourdes',  'Malolos',    'Garcia', '1992-08-22','2011-08-01','Budget Aide',3,             'active',1),
('EMP-063','Marcos',   'Kawit',      'Torres', '1988-12-05','2011-10-20','Engineering Aide',4,        'active',1),
('EMP-064','Natividad','Batangas',   'Flores', '1991-03-17','2012-01-05','Nurse I',5,                 'active',1),
('EMP-065','Oswaldo',  'Cavite',     'Reyes',  '1989-07-28','2012-03-15','Records Aide',2,            'active',1);
