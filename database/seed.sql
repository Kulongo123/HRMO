-- ============================================================
-- HRMO Seed Data
-- Run generate_passwords.php to get fresh bcrypt hashes,
-- then replace the password values below.
-- Default: admin / admin123  |  staff / staff123
-- ============================================================

USE hrmo_db;

-- ─── Users ───────────────────────────────────────────────────
-- admin / admin123  (hr_admin)
-- staff / staff123  (hr_staff)
INSERT INTO users (username, password, full_name, role) VALUES
('admin', '$2y$12$1Ad6TtSEkooL3iUJ8jArE.oOh4qTdvEg/LQS.OAnOo77bqjZeecLy', 'System Administrator', 'hr_admin'),
('staff', '$2y$12$60WIk0GBrduDn8RSQQ0.y.1rlJI3s8WyNp.obXIjk/psdFtTzAJuu', 'HR Staff Member', 'hr_staff');

-- ─── Departments ─────────────────────────────────────────────
INSERT INTO departments (name, code) VALUES
('Office of the Mayor',          'OM'),
('Human Resource Management',    'HRM'),
('Finance and Budget',           'FB'),
('Engineering and Public Works', 'EPW'),
('Health Services',              'HS');

-- ─── Employees (50 records covering all eligibility scenarios) ─
INSERT INTO employees (employee_id, first_name, last_name, middle_name, date_of_birth, date_of_employment, position, department_id, employment_status, created_by) VALUES
-- Mandatory retirement (age 65+)
('EMP-001','Maria','Santos','Cruz','1955-03-15','1985-06-01','Senior Administrative Officer',1,'active',1),
('EMP-002','Jose','Reyes','Dela Cruz','1953-07-22','1983-01-15','Department Head',2,'active',1),
('EMP-003','Ana','Garcia','Mendoza','1956-11-08','1986-03-20','Records Officer III',3,'active',1),
('EMP-004','Pedro','Lim','Tan','1954-01-30','1984-07-10','Budget Officer IV',3,'active',1),
('EMP-005','Rosa','Flores','Bautista','1957-05-12','1987-09-05','Engineer IV',4,'active',1),
('EMP-006','Carlos','Torres','Villanueva','1952-09-25','1982-04-18','Nurse IV',5,'active',1),
('EMP-007','Elena','Ramos','Castillo','1958-02-14','1988-11-22','Administrative Aide VI',1,'active',1),
('EMP-008','Manuel','Cruz','Aquino','1955-08-03','1985-02-28','Accountant III',3,'active',1),
('EMP-009','Luz','Hernandez','Morales','1953-12-19','1983-08-14','HR Officer III',2,'active',1),
('EMP-010','Ricardo','Gonzales','Pascual','1956-04-07','1986-10-30','Civil Engineer III',4,'active',1),
-- Optional retirement by age (60-64)
('EMP-011','Celia','Navarro','Domingo','1961-06-20','1991-03-10','Administrative Officer V',1,'active',1),
('EMP-012','Ernesto','Aguilar','Salazar','1962-09-14','1992-07-25','Budget Analyst III',3,'active',1),
('EMP-013','Felicia','Medina','Ocampo','1963-01-05','1993-01-15','Nurse III',5,'active',1),
('EMP-014','Gregorio','Vargas','Espinosa','1960-11-28','1990-05-20','Engineer III',4,'active',1),
('EMP-015','Herminia','Castro','Reyes','1964-03-17','1994-09-08','Records Officer II',2,'active',1),
('EMP-016','Ignacio','Ortiz','Dela Torre','1961-07-09','1991-11-30','Accountant II',3,'active',1),
('EMP-017','Josefa','Ruiz','Macaraeg','1962-12-23','1992-04-12','Administrative Aide IV',1,'active',1),
('EMP-018','Leandro','Moreno','Bautista','1963-05-31','1993-08-22','Health Officer II',5,'active',1),
('EMP-019','Milagros','Jimenez','Santos','1960-08-16','1990-02-14','HR Officer II',2,'active',1),
('EMP-020','Narciso','Romero','Cruz','1964-10-04','1994-06-18','Civil Engineer II',4,'active',1),
-- Optional retirement by service (15+ years, age < 60)
('EMP-021','Ofelia','Perez','Villanueva','1975-02-28','2005-01-10','Administrative Officer III',1,'active',1),
('EMP-022','Pablo','Sison','Aquino','1978-06-15','2004-03-20','Budget Officer II',3,'active',1),
('EMP-023','Quirino','Dela Cruz','Reyes','1980-09-22','2003-07-15','Nurse II',5,'active',1),
('EMP-024','Remedios','Bautista','Garcia','1977-04-11','2002-11-05','Engineer II',4,'active',1),
('EMP-025','Salvador','Aquino','Lim','1979-12-03','2001-05-28','Records Officer I',2,'active',1),
('EMP-026','Teresa','Pascual','Flores','1976-07-19','2000-09-14','Accountant I',3,'active',1),
('EMP-027','Uldarico','Morales','Torres','1981-03-07','2006-02-22','Administrative Aide II',1,'active',1),
('EMP-028','Violeta','Castillo','Hernandez','1982-10-25','2007-06-10','Health Aide',5,'active',1),
('EMP-029','Wilfredo','Domingo','Navarro','1983-01-14','2008-04-18','Draftsman II',4,'active',1),
('EMP-030','Ximena','Salazar','Aguilar','1984-08-30','2009-10-05','HR Assistant',2,'active',1),
-- Not yet eligible
('EMP-031','Yolanda','Ocampo','Medina','1985-05-16','2015-03-01','Administrative Aide I',1,'active',1),
('EMP-032','Zosimo','Espinosa','Vargas','1987-11-02','2016-07-15','Budget Aide',3,'active',1),
('EMP-033','Alicia','Dela Torre','Castro','1990-03-28','2017-01-20','Nurse I',5,'active',1),
('EMP-034','Benito','Macaraeg','Ortiz','1992-08-14','2018-05-10','Engineering Aide',4,'active',1),
('EMP-035','Caridad','Santos','Ruiz','1988-12-07','2019-09-25','Records Aide',2,'active',1),
('EMP-036','Dionisio','Cruz','Moreno','1993-04-21','2020-02-14','Accounting Aide',3,'active',1),
('EMP-037','Esperanza','Reyes','Jimenez','1991-09-09','2018-11-30','Administrative Aide I',1,'active',1),
('EMP-038','Faustino','Garcia','Romero','1994-01-17','2021-04-05','Health Aide',5,'active',1),
('EMP-039','Gloria','Lim','Perez','1989-06-25','2017-08-20','Draftsman I',4,'active',1),
('EMP-040','Hilario','Flores','Sison','1995-10-13','2022-01-10','HR Aide',2,'active',1),
('EMP-041','Imelda','Torres','Dela Cruz','1986-02-08','2016-03-15','Administrative Officer I',1,'active',1),
('EMP-042','Jacinto','Villanueva','Bautista','1997-07-30','2022-06-20','Budget Officer I',3,'active',1),
('EMP-043','Katrina','Aquino','Aquino','1996-11-18','2021-09-08','Nurse I',5,'active',1),
('EMP-044','Lorenzo','Bautista','Garcia','1998-04-05','2023-02-28','Engineering Aide',4,'active',1),
('EMP-045','Magdalena','Garcia','Lim','1990-08-22','2019-05-14','Records Officer I',2,'active',1),
('EMP-046','Nicanor','Hernandez','Flores','1999-01-11','2023-07-01','Accounting Aide',3,'active',1),
('EMP-047','Olympia','Morales','Torres','1988-05-29','2018-10-22','Administrative Aide III',1,'active',1),
('EMP-048','Porfirio','Navarro','Castillo','2000-09-16','2024-01-15','Health Aide',5,'active',1),
('EMP-049','Quirina','Domingo','Hernandez','1991-12-04','2020-08-30','Draftsman I',4,'active',1),
('EMP-050','Rodrigo','Salazar','Navarro','1993-03-20','2021-11-05','HR Aide',2,'active',1);
