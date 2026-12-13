-- BusGo | Public demo database setup
-- For a NEW, empty database only. Do not import into your existing project database.
-- No user accounts, password hashes, bookings or passenger records are included.
-- Demo schedules cover tomorrow through seven days from the database server's local date.

CREATE DATABASE IF NOT EXISTS `bus_booking_db`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bus_booking_db`;

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `buses` (
  `bus_id` int(11) NOT NULL AUTO_INCREMENT,
  `bus_name` varchar(100) NOT NULL,
  `bus_number` varchar(30) NOT NULL,
  `bus_type` varchar(50) NOT NULL,
  `total_seats` int(11) NOT NULL,
  PRIMARY KEY (`bus_id`),
  UNIQUE KEY `bus_number` (`bus_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schedules` (
  `schedule_id` int(11) NOT NULL AUTO_INCREMENT,
  `bus_id` int(11) NOT NULL,
  `source` varchar(100) NOT NULL,
  `destination` varchar(100) NOT NULL,
  `departure_time` datetime NOT NULL,
  `arrival_time` datetime NOT NULL,
  `fare` decimal(10,2) NOT NULL,
  PRIMARY KEY (`schedule_id`),
  KEY `bus_id` (`bus_id`),
  CONSTRAINT `schedules_ibfk_1` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`bus_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seats` (
  `schedule_id` int(11) NOT NULL,
  `seat_number` varchar(10) NOT NULL,
  PRIMARY KEY (`schedule_id`,`seat_number`),
  CONSTRAINT `seats_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`schedule_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `pnr_number` varchar(30) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `booking_date` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `pnr_number` (`pnr_number`),
  UNIQUE KEY `booking_id` (`booking_id`,`schedule_id`),
  KEY `user_id` (`user_id`),
  KEY `schedule_id` (`schedule_id`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedules` (`schedule_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `passengers` (
  `passenger_id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `passenger_name` varchar(100) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` varchar(20) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `seat_number` varchar(10) NOT NULL,
  PRIMARY KEY (`passenger_id`),
  UNIQUE KEY `schedule_id` (`schedule_id`,`seat_number`),
  KEY `booking_id` (`booking_id`,`schedule_id`),
  CONSTRAINT `passengers_ibfk_1` FOREIGN KEY (`booking_id`,`schedule_id`) REFERENCES `bookings` (`booking_id`,`schedule_id`),
  CONSTRAINT `passengers_ibfk_2` FOREIGN KEY (`schedule_id`,`seat_number`) REFERENCES `seats` (`schedule_id`,`seat_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO buses (bus_name,bus_number,bus_type,total_seats) VALUES
('Orange Travels','DEMO001','AC Seater',32),
('Morning Star Travels','DEMO002','Non-AC Seater',32),
('Sri Krishna Travels','DEMO003','AC Seater',32),
('Coastal Express','DEMO004','AC Seater',32),
('Sunrise Travels','DEMO005','Non-AC Seater',32),
('Royal Express','DEMO006','AC Seater',32),
('BlueLine Travels','DEMO007','Non-AC Seater',32),
('GreenWay Travels','DEMO008','AC Seater',32),
('CityLink Express','DEMO009','AC Seater',32),
('Southern Express','DEMO010','AC Seater',32),
('MetroLink Travels','DEMO011','Non-AC Seater',32),
('RiverLine Travels','DEMO012','Non-AC Seater',32),
('Capital Express','DEMO013','AC Seater',32),
('BayLink Travels','DEMO014','Non-AC Seater',32),
('Ocean Express','DEMO015','AC Seater',32),
('Temple City Travels','DEMO016','Non-AC Seater',32),
('Garden City Travels','DEMO017','Non-AC Seater',32),
('SouthLink Travels','DEMO018','Non-AC Seater',32),
('BusGo Bengaluru - Chennai AC','DEMO019','AC Seater',32),
('BusGo Bengaluru - Chennai Non-AC','DEMO020','Non-AC Seater',32),
('BusGo Bengaluru - Guntur AC','DEMO021','AC Seater',32),
('BusGo Bengaluru - Guntur Non-AC','DEMO022','Non-AC Seater',32),
('BusGo Bengaluru - Hyderabad AC','DEMO023','AC Seater',32),
('BusGo Bengaluru - Hyderabad Non-AC','DEMO024','Non-AC Seater',32),
('BusGo Bengaluru - Tirupati AC','DEMO025','AC Seater',32),
('BusGo Bengaluru - Tirupati Non-AC','DEMO026','Non-AC Seater',32),
('BusGo Bengaluru - Vijayawada AC','DEMO027','AC Seater',32),
('BusGo Bengaluru - Vijayawada Non-AC','DEMO028','Non-AC Seater',32),
('BusGo Bengaluru - Visakhapatnam AC','DEMO029','AC Seater',32),
('BusGo Bengaluru - Visakhapatnam Non-AC','DEMO030','Non-AC Seater',32),
('BusGo Chennai - Bengaluru AC','DEMO031','AC Seater',32),
('BusGo Chennai - Bengaluru Non-AC','DEMO032','Non-AC Seater',32),
('BusGo Chennai - Guntur AC','DEMO033','AC Seater',32),
('BusGo Chennai - Guntur Non-AC','DEMO034','Non-AC Seater',32),
('BusGo Chennai - Hyderabad AC','DEMO035','AC Seater',32),
('BusGo Chennai - Hyderabad Non-AC','DEMO036','Non-AC Seater',32),
('BusGo Chennai - Tirupati AC','DEMO037','AC Seater',32),
('BusGo Chennai - Tirupati Non-AC','DEMO038','Non-AC Seater',32),
('BusGo Chennai - Vijayawada AC','DEMO039','AC Seater',32),
('BusGo Chennai - Vijayawada Non-AC','DEMO040','Non-AC Seater',32),
('BusGo Chennai - Visakhapatnam AC','DEMO041','AC Seater',32),
('BusGo Chennai - Visakhapatnam Non-AC','DEMO042','Non-AC Seater',32),
('BusGo Guntur - Bengaluru AC','DEMO043','AC Seater',32),
('BusGo Guntur - Bengaluru Non-AC','DEMO044','Non-AC Seater',32),
('BusGo Guntur - Vijayawada AC','DEMO045','AC Seater',32),
('BusGo Guntur - Vijayawada Non-AC','DEMO046','Non-AC Seater',32),
('BusGo Hyderabad - Bengaluru AC','DEMO047','AC Seater',32),
('BusGo Hyderabad - Bengaluru Non-AC','DEMO048','Non-AC Seater',32),
('BusGo Hyderabad - Chennai AC','DEMO049','AC Seater',32),
('BusGo Hyderabad - Chennai Non-AC','DEMO050','Non-AC Seater',32),
('BusGo Hyderabad - Tirupati AC','DEMO051','AC Seater',32),
('BusGo Hyderabad - Tirupati Non-AC','DEMO052','Non-AC Seater',32),
('BusGo Hyderabad - Visakhapatnam AC','DEMO053','AC Seater',32),
('BusGo Hyderabad - Visakhapatnam Non-AC','DEMO054','Non-AC Seater',32),
('BusGo Tirupati - Chennai AC','DEMO055','AC Seater',32),
('BusGo Tirupati - Chennai Non-AC','DEMO056','Non-AC Seater',32),
('BusGo Tirupati - Guntur AC','DEMO057','AC Seater',32),
('BusGo Tirupati - Guntur Non-AC','DEMO058','Non-AC Seater',32),
('BusGo Tirupati - Hyderabad AC','DEMO059','AC Seater',32),
('BusGo Tirupati - Hyderabad Non-AC','DEMO060','Non-AC Seater',32),
('BusGo Tirupati - Vijayawada AC','DEMO061','AC Seater',32),
('BusGo Tirupati - Vijayawada Non-AC','DEMO062','Non-AC Seater',32),
('BusGo Tirupati - Visakhapatnam AC','DEMO063','AC Seater',32),
('BusGo Tirupati - Visakhapatnam Non-AC','DEMO064','Non-AC Seater',32),
('BusGo Vijayawada - Bengaluru AC','DEMO065','AC Seater',32),
('BusGo Vijayawada - Bengaluru Non-AC','DEMO066','Non-AC Seater',32),
('BusGo Vijayawada - Chennai AC','DEMO067','AC Seater',32),
('BusGo Vijayawada - Chennai Non-AC','DEMO068','Non-AC Seater',32),
('BusGo Vijayawada - Guntur AC','DEMO069','AC Seater',32),
('BusGo Vijayawada - Guntur Non-AC','DEMO070','Non-AC Seater',32),
('BusGo Vijayawada - Tirupati AC','DEMO071','AC Seater',32),
('BusGo Vijayawada - Tirupati Non-AC','DEMO072','Non-AC Seater',32),
('BusGo Vijayawada - Visakhapatnam AC','DEMO073','AC Seater',32),
('BusGo Vijayawada - Visakhapatnam Non-AC','DEMO074','Non-AC Seater',32),
('BusGo Visakhapatnam - Bengaluru AC','DEMO075','AC Seater',32),
('BusGo Visakhapatnam - Bengaluru Non-AC','DEMO076','Non-AC Seater',32),
('BusGo Visakhapatnam - Chennai AC','DEMO077','AC Seater',32),
('BusGo Visakhapatnam - Chennai Non-AC','DEMO078','Non-AC Seater',32),
('BusGo Visakhapatnam - Hyderabad AC','DEMO079','AC Seater',32),
('BusGo Visakhapatnam - Hyderabad Non-AC','DEMO080','Non-AC Seater',32),
('BusGo Visakhapatnam - Tirupati AC','DEMO081','AC Seater',32),
('BusGo Visakhapatnam - Tirupati Non-AC','DEMO082','Non-AC Seater',32),
('BusGo Visakhapatnam - Vijayawada AC','DEMO083','AC Seater',32),
('BusGo Visakhapatnam - Vijayawada Non-AC','DEMO084','Non-AC Seater',32)
ON DUPLICATE KEY UPDATE bus_number=VALUES(bus_number);

-- Schedule each of the 84 demo buses for tomorrow through seven days from today.
-- Arrival is calculated from travel duration, including overnight journeys.
INSERT INTO schedules (bus_id,source,destination,departure_time,arrival_time,fare)
SELECT b.bus_id, r.src, r.dst,
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL d.n DAY),r.departure),
       DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL d.n DAY),r.departure),INTERVAL r.hours HOUR),
       r.fare
FROM (
    SELECT 'DEMO001' AS bus_no,'Hyderabad' AS src,'Guntur' AS dst,'08:00:00' AS departure,6 AS hours,650.00 AS fare
    UNION ALL SELECT 'DEMO002','Hyderabad','Guntur','10:00:00',6,450.00
    UNION ALL SELECT 'DEMO003','Guntur','Hyderabad','09:00:00',6,550.00
    UNION ALL SELECT 'DEMO004','Hyderabad','Vijayawada','07:00:00',6,600.00
    UNION ALL SELECT 'DEMO005','Vijayawada','Hyderabad','14:00:00',6,500.00
    UNION ALL SELECT 'DEMO006','Guntur','Visakhapatnam','08:00:00',8,750.00
    UNION ALL SELECT 'DEMO007','Visakhapatnam','Guntur','09:00:00',8,600.00
    UNION ALL SELECT 'DEMO008','Guntur','Tirupati','07:00:00',7,700.00
    UNION ALL SELECT 'DEMO009','Tirupati','Bengaluru','10:00:00',5,650.00
    UNION ALL SELECT 'DEMO010','Guntur','Chennai','21:00:00',8,950.00
    UNION ALL SELECT 'DEMO011','Guntur','Hyderabad','11:00:00',6,400.00
    UNION ALL SELECT 'DEMO012','Hyderabad','Vijayawada','09:00:00',6,450.00
    UNION ALL SELECT 'DEMO013','Vijayawada','Hyderabad','12:00:00',6,650.00
    UNION ALL SELECT 'DEMO014','Guntur','Visakhapatnam','10:00:00',8,550.00
    UNION ALL SELECT 'DEMO015','Visakhapatnam','Guntur','07:00:00',8,800.00
    UNION ALL SELECT 'DEMO016','Guntur','Tirupati','09:00:00',7,500.00
    UNION ALL SELECT 'DEMO017','Tirupati','Bengaluru','12:00:00',5,450.00
    UNION ALL SELECT 'DEMO018','Guntur','Chennai','19:00:00',8,700.00
    UNION ALL SELECT 'DEMO019','Bengaluru','Chennai','08:00:00',7,800.00
    UNION ALL SELECT 'DEMO020','Bengaluru','Chennai','10:00:00',7,600.00
    UNION ALL SELECT 'DEMO021','Bengaluru','Guntur','08:00:00',11,1200.00
    UNION ALL SELECT 'DEMO022','Bengaluru','Guntur','10:00:00',11,1000.00
    UNION ALL SELECT 'DEMO023','Bengaluru','Hyderabad','08:00:00',10,1100.00
    UNION ALL SELECT 'DEMO024','Bengaluru','Hyderabad','10:00:00',10,900.00
    UNION ALL SELECT 'DEMO025','Bengaluru','Tirupati','08:00:00',5,650.00
    UNION ALL SELECT 'DEMO026','Bengaluru','Tirupati','10:00:00',5,450.00
    UNION ALL SELECT 'DEMO027','Bengaluru','Vijayawada','08:00:00',12,1250.00
    UNION ALL SELECT 'DEMO028','Bengaluru','Vijayawada','10:00:00',12,1050.00
    UNION ALL SELECT 'DEMO029','Bengaluru','Visakhapatnam','08:00:00',16,1550.00
    UNION ALL SELECT 'DEMO030','Bengaluru','Visakhapatnam','10:00:00',16,1350.00
    UNION ALL SELECT 'DEMO031','Chennai','Bengaluru','08:00:00',7,800.00
    UNION ALL SELECT 'DEMO032','Chennai','Bengaluru','10:00:00',7,600.00
    UNION ALL SELECT 'DEMO033','Chennai','Guntur','08:00:00',8,950.00
    UNION ALL SELECT 'DEMO034','Chennai','Guntur','10:00:00',8,750.00
    UNION ALL SELECT 'DEMO035','Chennai','Hyderabad','08:00:00',12,1200.00
    UNION ALL SELECT 'DEMO036','Chennai','Hyderabad','10:00:00',12,1000.00
    UNION ALL SELECT 'DEMO037','Chennai','Tirupati','08:00:00',4,550.00
    UNION ALL SELECT 'DEMO038','Chennai','Tirupati','10:00:00',4,500.00
    UNION ALL SELECT 'DEMO039','Chennai','Vijayawada','08:00:00',9,1000.00
    UNION ALL SELECT 'DEMO040','Chennai','Vijayawada','10:00:00',9,800.00
    UNION ALL SELECT 'DEMO041','Chennai','Visakhapatnam','08:00:00',13,1300.00
    UNION ALL SELECT 'DEMO042','Chennai','Visakhapatnam','10:00:00',13,1100.00
    UNION ALL SELECT 'DEMO043','Guntur','Bengaluru','08:00:00',11,1200.00
    UNION ALL SELECT 'DEMO044','Guntur','Bengaluru','10:00:00',11,1000.00
    UNION ALL SELECT 'DEMO045','Guntur','Vijayawada','08:00:00',1,200.00
    UNION ALL SELECT 'DEMO046','Guntur','Vijayawada','10:00:00',1,150.00
    UNION ALL SELECT 'DEMO047','Hyderabad','Bengaluru','08:00:00',10,1100.00
    UNION ALL SELECT 'DEMO048','Hyderabad','Bengaluru','10:00:00',10,900.00
    UNION ALL SELECT 'DEMO049','Hyderabad','Chennai','08:00:00',12,1200.00
    UNION ALL SELECT 'DEMO050','Hyderabad','Chennai','10:00:00',12,1000.00
    UNION ALL SELECT 'DEMO051','Hyderabad','Tirupati','08:00:00',10,1000.00
    UNION ALL SELECT 'DEMO052','Hyderabad','Tirupati','10:00:00',10,800.00
    UNION ALL SELECT 'DEMO053','Hyderabad','Visakhapatnam','08:00:00',12,1150.00
    UNION ALL SELECT 'DEMO054','Hyderabad','Visakhapatnam','10:00:00',12,950.00
    UNION ALL SELECT 'DEMO055','Tirupati','Chennai','08:00:00',4,550.00
    UNION ALL SELECT 'DEMO056','Tirupati','Chennai','10:00:00',4,500.00
    UNION ALL SELECT 'DEMO057','Tirupati','Guntur','08:00:00',7,700.00
    UNION ALL SELECT 'DEMO058','Tirupati','Guntur','10:00:00',7,500.00
    UNION ALL SELECT 'DEMO059','Tirupati','Hyderabad','08:00:00',10,1000.00
    UNION ALL SELECT 'DEMO060','Tirupati','Hyderabad','10:00:00',10,800.00
    UNION ALL SELECT 'DEMO061','Tirupati','Vijayawada','08:00:00',7,750.00
    UNION ALL SELECT 'DEMO062','Tirupati','Vijayawada','10:00:00',7,550.00
    UNION ALL SELECT 'DEMO063','Tirupati','Visakhapatnam','08:00:00',12,1200.00
    UNION ALL SELECT 'DEMO064','Tirupati','Visakhapatnam','10:00:00',12,1000.00
    UNION ALL SELECT 'DEMO065','Vijayawada','Bengaluru','08:00:00',12,1250.00
    UNION ALL SELECT 'DEMO066','Vijayawada','Bengaluru','10:00:00',12,1050.00
    UNION ALL SELECT 'DEMO067','Vijayawada','Chennai','08:00:00',9,1000.00
    UNION ALL SELECT 'DEMO068','Vijayawada','Chennai','10:00:00',9,800.00
    UNION ALL SELECT 'DEMO069','Vijayawada','Guntur','08:00:00',1,200.00
    UNION ALL SELECT 'DEMO070','Vijayawada','Guntur','10:00:00',1,150.00
    UNION ALL SELECT 'DEMO071','Vijayawada','Tirupati','08:00:00',7,750.00
    UNION ALL SELECT 'DEMO072','Vijayawada','Tirupati','10:00:00',7,550.00
    UNION ALL SELECT 'DEMO073','Vijayawada','Visakhapatnam','08:00:00',7,750.00
    UNION ALL SELECT 'DEMO074','Vijayawada','Visakhapatnam','10:00:00',7,550.00
    UNION ALL SELECT 'DEMO075','Visakhapatnam','Bengaluru','08:00:00',16,1550.00
    UNION ALL SELECT 'DEMO076','Visakhapatnam','Bengaluru','10:00:00',16,1350.00
    UNION ALL SELECT 'DEMO077','Visakhapatnam','Chennai','08:00:00',13,1300.00
    UNION ALL SELECT 'DEMO078','Visakhapatnam','Chennai','10:00:00',13,1100.00
    UNION ALL SELECT 'DEMO079','Visakhapatnam','Hyderabad','08:00:00',12,1150.00
    UNION ALL SELECT 'DEMO080','Visakhapatnam','Hyderabad','10:00:00',12,950.00
    UNION ALL SELECT 'DEMO081','Visakhapatnam','Tirupati','08:00:00',12,1200.00
    UNION ALL SELECT 'DEMO082','Visakhapatnam','Tirupati','10:00:00',12,1000.00
    UNION ALL SELECT 'DEMO083','Visakhapatnam','Vijayawada','08:00:00',7,750.00
    UNION ALL SELECT 'DEMO084','Visakhapatnam','Vijayawada','10:00:00',7,550.00
) r
JOIN buses b ON b.bus_number=r.bus_no
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7) d
WHERE NOT EXISTS (
    SELECT 1 FROM schedules s WHERE s.bus_id=b.bus_id
    AND s.source=r.src AND s.destination=r.dst
    AND s.departure_time=TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL d.n DAY),r.departure)
);

-- Add missing seats only; preserve existing seat and passenger records.
INSERT INTO seats (schedule_id,seat_number)
SELECT s.schedule_id,CONCAT('S',LPAD(a.n*10+c.n,2,'0'))
FROM schedules s
JOIN buses b ON b.bus_id=s.bus_id
CROSS JOIN (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3) a
CROSS JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10) c
WHERE b.bus_number IN ('DEMO001','DEMO002','DEMO003','DEMO004','DEMO005','DEMO006','DEMO007','DEMO008','DEMO009','DEMO010','DEMO011','DEMO012','DEMO013','DEMO014','DEMO015','DEMO016','DEMO017','DEMO018','DEMO019','DEMO020','DEMO021','DEMO022','DEMO023','DEMO024','DEMO025','DEMO026','DEMO027','DEMO028','DEMO029','DEMO030','DEMO031','DEMO032','DEMO033','DEMO034','DEMO035','DEMO036','DEMO037','DEMO038','DEMO039','DEMO040','DEMO041','DEMO042','DEMO043','DEMO044','DEMO045','DEMO046','DEMO047','DEMO048','DEMO049','DEMO050','DEMO051','DEMO052','DEMO053','DEMO054','DEMO055','DEMO056','DEMO057','DEMO058','DEMO059','DEMO060','DEMO061','DEMO062','DEMO063','DEMO064','DEMO065','DEMO066','DEMO067','DEMO068','DEMO069','DEMO070','DEMO071','DEMO072','DEMO073','DEMO074','DEMO075','DEMO076','DEMO077','DEMO078','DEMO079','DEMO080','DEMO081','DEMO082','DEMO083','DEMO084')
AND a.n*10+c.n <= LEAST(b.total_seats,32)
AND NOT EXISTS (SELECT 1 FROM seats st WHERE st.schedule_id=s.schedule_id
    AND st.seat_number=CONCAT('S',LPAD(a.n*10+c.n,2,'0')));
COMMIT;
