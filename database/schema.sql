-- MySQL 8+ / InnoDB

CREATE TABLE organizational_units (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  unit_name VARCHAR(150) NOT NULL,
  unit_code CHAR(2) NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_units_unit_code (unit_code),
  KEY idx_units_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE personnel (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  personnel_code VARCHAR(50) NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  national_code CHAR(10) NOT NULL,
  unit_id BIGINT UNSIGNED NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_personnel_national_code (national_code),
  KEY idx_personnel_personnel_code (personnel_code),
  KEY idx_personnel_unit_id (unit_id),
  CONSTRAINT fk_personnel_unit_id FOREIGN KEY (unit_id) REFERENCES organizational_units(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('HR_Manager','Project_Manager','Project_Administrative_Officer','Finance_Manager','CEO') NOT NULL,
  unit_id BIGINT UNSIGNED NULL,
  personnel_id BIGINT UNSIGNED NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role),
  KEY idx_users_unit_id (unit_id),
  KEY idx_users_personnel_id (personnel_id),
  CONSTRAINT fk_users_unit_id FOREIGN KEY (unit_id) REFERENCES organizational_units(id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_users_personnel_id FOREIGN KEY (personnel_id) REFERENCES personnel(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE monthly_work_records (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  personnel_id BIGINT UNSIGNED NOT NULL,
  unit_id BIGINT UNSIGNED NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  month TINYINT UNSIGNED NOT NULL,
  status ENUM('Draft','Approved_by_Project_Manager','Approved_by_HR','Approved_by_Finance','Approved_by_CEO') NOT NULL DEFAULT 'Draft',
  karkerd DECIMAL(10,2) NOT NULL DEFAULT 0,
  overtime DECIMAL(10,2) NOT NULL DEFAULT 0,
  managerial_overtime DECIMAL(10,2) NOT NULL DEFAULT 0,
  holiday_work DECIMAL(10,2) NOT NULL DEFAULT 0,
  friday_work DECIMAL(10,2) NOT NULL DEFAULT 0,
  night_work DECIMAL(10,2) NOT NULL DEFAULT 0,
  shift_1 DECIMAL(10,2) NOT NULL DEFAULT 0,
  shift_2 DECIMAL(10,2) NOT NULL DEFAULT 0,
  shift_3 DECIMAL(10,2) NOT NULL DEFAULT 0,
  hourly_leave DECIMAL(10,2) NOT NULL DEFAULT 0,
  daily_leave DECIMAL(10,2) NOT NULL DEFAULT 0,
  absence DECIMAL(10,2) NOT NULL DEFAULT 0,
  late_penalty DECIMAL(10,2) NOT NULL DEFAULT 0,
  mission DECIMAL(10,2) NOT NULL DEFAULT 0,
  sick_leave DECIMAL(10,2) NOT NULL DEFAULT 0,
  transport_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  parking_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  food_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  mobile_cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  productivity_bonus DECIMAL(12,2) NOT NULL DEFAULT 0,
  other_payments DECIMAL(12,2) NOT NULL DEFAULT 0,
  supplementary_insurance DECIMAL(12,2) NOT NULL DEFAULT 0,
  advance_payment DECIMAL(12,2) NOT NULL DEFAULT 0,
  loan DECIMAL(12,2) NOT NULL DEFAULT 0,
  other_deductions DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_work_personnel_year_month (personnel_id, year, month),
  KEY idx_work_unit_id (unit_id),
  KEY idx_work_year (year),
  KEY idx_work_month (month),
  CONSTRAINT fk_work_personnel_id FOREIGN KEY (personnel_id) REFERENCES personnel(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_work_unit_id FOREIGN KEY (unit_id) REFERENCES organizational_units(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  meta JSON NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_user_id (user_id),
  KEY idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_user_id FOREIGN KEY (user_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

