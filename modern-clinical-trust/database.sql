-- Modern Clinical Trust — import in phpMyAdmin (MySQL 5.7+/MariaDB 10.2+)
-- CREATE DATABASE IF NOT EXISTS modern_clinical_trust CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE modern_clinical_trust;

CREATE TABLE departments(id INT AUTO_INCREMENT PRIMARY KEY, department_name VARCHAR(80) NOT NULL UNIQUE, description TEXT) ENGINE=InnoDB;
CREATE TABLE doctors(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, department_id INT NOT NULL, specialty VARCHAR(80) NOT NULL,
 qualification VARCHAR(120), experience INT DEFAULT 0, phone VARCHAR(20), email VARCHAR(100), consultation_fee DECIMAL(10,2) DEFAULT 0,
 schedule VARCHAR(80), status ENUM('active','inactive') DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(department_id), INDEX(status), FOREIGN KEY(department_id) REFERENCES departments(id)) ENGINE=InnoDB;
CREATE TABLE treatments(id INT AUTO_INCREMENT PRIMARY KEY, department_id INT NOT NULL, treatment_name VARCHAR(100) NOT NULL, description VARCHAR(255),
 fee DECIMAL(10,2) NOT NULL, insurance_allowed TINYINT(1) DEFAULT 1, status ENUM('active','inactive') DEFAULT 'active',
 INDEX(department_id), FOREIGN KEY(department_id) REFERENCES departments(id)) ENGINE=InnoDB;
CREATE TABLE doctor_availability(id INT AUTO_INCREMENT PRIMARY KEY, doctor_id INT NOT NULL, available_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL,
 status ENUM('available','unavailable') DEFAULT 'available', INDEX(doctor_id,available_date), FOREIGN KEY(doctor_id) REFERENCES doctors(id)) ENGINE=InnoDB;
CREATE TABLE insurance(id INT AUTO_INCREMENT PRIMARY KEY, insurance_name VARCHAR(80) NOT NULL, discount_percentage DECIMAL(5,2) NOT NULL DEFAULT 0, status ENUM('active','inactive') DEFAULT 'active') ENGINE=InnoDB;
CREATE TABLE patients(id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(100) NOT NULL, age INT NOT NULL, gender ENUM('Male','Female','Other') NOT NULL,
 phone VARCHAR(20) NOT NULL, email VARCHAR(100) NOT NULL, address VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(phone), INDEX(email)) ENGINE=InnoDB;
CREATE TABLE token_counter(yr INT PRIMARY KEY, n INT NOT NULL) ENGINE=InnoDB;
CREATE TABLE appointments(id INT AUTO_INCREMENT PRIMARY KEY, appointment_id VARCHAR(20) UNIQUE, token_number VARCHAR(20) NOT NULL UNIQUE,
 patient_id INT NOT NULL, doctor_id INT NOT NULL, department_id INT NOT NULL, treatment_id INT NOT NULL,
 appointment_date DATE NOT NULL, appointment_time TIME NOT NULL, reason VARCHAR(500), insurance_type VARCHAR(80),
 treatment_fee DECIMAL(10,2) NOT NULL, insurance_discount DECIMAL(10,2) NOT NULL DEFAULT 0, payable_amount DECIMAL(10,2) NOT NULL,
 appointment_status ENUM('Pending','Confirmed','Completed','Cancelled','No Show') DEFAULT 'Pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 -- double-booking guard: one active booking per doctor/date/time (Cancelled frees the slot)
 slot_lock VARCHAR(40) AS (IF(appointment_status='Cancelled',NULL,CONCAT(doctor_id,'|',appointment_date,'|',appointment_time))) STORED,
 UNIQUE(slot_lock), INDEX(patient_id), INDEX(appointment_date), INDEX(appointment_status),
 FOREIGN KEY(patient_id) REFERENCES patients(id), FOREIGN KEY(doctor_id) REFERENCES doctors(id),
 FOREIGN KEY(department_id) REFERENCES departments(id), FOREIGN KEY(treatment_id) REFERENCES treatments(id)) ENGINE=InnoDB;
CREATE TABLE payments(id INT AUTO_INCREMENT PRIMARY KEY, appointment_id INT NOT NULL UNIQUE, payment_id VARCHAR(30) NOT NULL UNIQUE, amount DECIMAL(10,2) NOT NULL,
 payment_method ENUM('Cash at Hospital','UPI','Debit/Credit Card','Online Payment') NOT NULL, payment_status ENUM('Paid','Pay at Hospital','Failed') NOT NULL,
 payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(appointment_id) REFERENCES appointments(id)) ENGINE=InnoDB;
CREATE TABLE admin_users(id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, role VARCHAR(30) DEFAULT 'admin', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE contact_messages(id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(100) NOT NULL, phone VARCHAR(20), subject VARCHAR(150), message TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;

INSERT INTO departments(department_name,description) VALUES
('Cardiology','Heart and vascular care'),('Neurology','Brain and nervous system'),('Orthopedics','Bones, joints and muscles'),
('Pediatrics','Care for infants and children'),('Radiology','Imaging and diagnostics'),('General Medicine','Primary and family care'),
('Dermatology','Skin, hair and nails'),('Gynecology','Women''s health'),('Emergency Medicine','Round-the-clock emergency care');

INSERT INTO treatments(department_id,treatment_name,description,fee) VALUES
(1,'Cardiology Consultation','Consult a heart specialist',1000),(1,'ECG','Electrocardiogram',600),(1,'Heart Checkup','Complete cardiac screening',2500),
(2,'Neurology Consultation','Consult a neurologist',1200),(2,'Brain/Nerve Consultation','Detailed neurological review',1800),
(3,'Orthopedic Consultation','Consult a bone specialist',900),(3,'Joint Treatment','Joint pain evaluation and care',1500),(3,'Physiotherapy Consultation','Physio assessment',700),
(4,'Pediatric Consultation','Consult a pediatrician',700),(4,'Child Health Checkup','Growth and vaccination review',900),
(5,'X-Ray','Digital X-ray',500),(5,'Ultrasound','Ultrasound scan',1200),(5,'CT Scan','CT imaging',3500),(5,'MRI','MRI imaging',5000),
(6,'General Consultation','Consult a physician',500),(7,'Dermatology Consultation','Skin consultation',800),
(8,'Gynecology Consultation','Women''s health consultation',900),(9,'Emergency Consultation','Immediate emergency assessment',1500);

INSERT INTO doctors(name,department_id,specialty,qualification,experience,phone,email,consultation_fee,schedule) VALUES
('Dr. Arjun Mehta',1,'Cardiology','MD, DM (Cardiology)',18,'5551230001','arjun@modernclinical.com',1000,'Mon-Sat, 9AM-4PM'),
('Dr. Sneha Kulkarni',1,'Cardiology','MD, DNB (Cardiology)',11,'5551230002','sneha@modernclinical.com',1000,'Mon-Sat, 9AM-4PM'),
('Dr. Rohan Deshmukh',2,'Neurology','MD, DM (Neurology)',14,'5551230003','rohan@modernclinical.com',1200,'Mon-Sat, 9AM-4PM'),
('Dr. Vikram Patil',3,'Orthopedics','MS (Orthopedics)',16,'5551230004','vikram@modernclinical.com',900,'Mon-Sat, 9AM-4PM'),
('Dr. Anita Joshi',4,'Pediatrics','MD (Pediatrics)',12,'5551230005','anita@modernclinical.com',700,'Mon-Sat, 9AM-4PM'),
('Dr. Sameer Shah',5,'Radiology','MD (Radiodiagnosis)',15,'5551230006','sameer@modernclinical.com',500,'Mon-Sat, 9AM-4PM'),
('Dr. Kavita Rao',6,'General Medicine','MBBS, MD (Medicine)',20,'5551230007','kavita@modernclinical.com',500,'Mon-Sat, 9AM-4PM'),
('Dr. Nikhil Jain',6,'General Medicine','MBBS, DNB (Medicine)',8,'5551230008','nikhil@modernclinical.com',500,'Mon-Sat, 9AM-4PM'),
('Dr. Meera Iyer',7,'Dermatology','MD (Dermatology)',10,'5551230009','meera@modernclinical.com',800,'Mon-Sat, 9AM-4PM'),
('Dr. Sunita Pawar',8,'Gynecology','MS (OB-GYN)',17,'5551230010','sunita@modernclinical.com',900,'Mon-Sat, 9AM-4PM'),
('Dr. Faisal Khan',9,'Emergency Medicine','MD (Emergency Medicine)',13,'5551230011','faisal@modernclinical.com',1500,'Every day, 24/7');

INSERT INTO insurance(insurance_name,discount_percentage) VALUES ('No Insurance',0),('Government Insurance',40),('Private Insurance',20),('Corporate Insurance',30);

-- 60 days of availability (Mon-Sat 09:00-16:00; Emergency every day 24/7). Re-run this block later to extend.
INSERT INTO doctor_availability(doctor_id,available_date,start_time,end_time)
SELECT d.id, CURDATE()+INTERVAL n.n DAY, IF(d.department_id=9,'00:00:00','09:00:00'), IF(d.department_id=9,'23:59:00','16:00:00')
FROM doctors d JOIN (SELECT a.x+b.x*10 AS n FROM (SELECT 0 x UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) a,
 (SELECT 0 x UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) b) n
WHERE d.department_id=9 OR DAYOFWEEK(CURDATE()+INTERVAL n.n DAY)<>1;
