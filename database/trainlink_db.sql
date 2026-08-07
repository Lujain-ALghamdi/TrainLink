-- TrainLink database schema and demo seed data
-- NOTE: all seed data below is synthetic/fictitious, generated for
-- demonstration purposes only. It does not represent real people,
-- companies, or institutions. Password hashes are placeholders and are
-- NOT valid credentials for any account.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `trainlink_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_supervisors`
--

CREATE TABLE `academic_supervisors` (
  `user_id` int(11) NOT NULL,
  `department` varchar(100) NOT NULL,
  `office_location` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `academic_supervisors` (`user_id`, `department`, `office_location`) VALUES
(19, 'Information Technology', 'Building A, Room 101');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `opportunity_id` int(11) NOT NULL,
  `status` enum('pending','accepted','rejected','interview') DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `applications` (`id`, `student_id`, `opportunity_id`, `status`, `applied_at`, `notes`) VALUES
(1, 4, 1, 'accepted', '2026-03-05 22:56:12', NULL),
(2, 5, 1, 'accepted', '2026-03-05 22:56:12', NULL),
(3, 6, 2, 'pending', '2026-03-05 22:56:12', NULL),
(4, 7, 3, 'pending', '2026-03-05 22:56:12', NULL),
(5, 8, 3, 'rejected', '2026-03-05 22:56:12', NULL),
(6, 4, 2, 'pending', '2026-03-17 01:01:04', NULL),
(7, 4, 3, 'pending', '2026-03-17 01:28:49', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','late','excused') NOT NULL,
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `attendance` (`id`, `student_id`, `date`, `status`, `notes`) VALUES
(1, 4, '2026-03-05', 'present', NULL),
(2, 4, '2026-03-04', 'present', NULL),
(3, 4, '2026-03-03', 'present', NULL),
(4, 4, '2026-03-02', 'present', NULL),
(5, 4, '2026-03-01', 'present', NULL),
(6, 6, '2026-03-05', 'present', NULL),
(7, 6, '2026-03-04', 'present', NULL),
(8, 6, '2026-03-03', 'present', NULL),
(9, 6, '2026-03-02', 'present', NULL),
(10, 6, '2026-03-01', 'present', NULL),
(11, 7, '2026-03-05', 'present', NULL),
(12, 7, '2026-03-04', 'present', NULL),
(13, 7, '2026-03-03', 'present', NULL),
(14, 7, '2026-03-02', 'present', NULL),
(15, 7, '2026-03-01', 'present', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `company_ratings`
--

CREATE TABLE `company_ratings` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `training_supervisor_id` int(11) NOT NULL,
  `opportunity_id` int(11) NOT NULL,
  `quality_rating` int(11) DEFAULT 0,
  `support_rating` int(11) DEFAULT 0,
  `environment_rating` int(11) DEFAULT 0,
  `overall_rating` int(11) DEFAULT 0,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 4, 'System Notice', 'Database populated.', NULL, 0, '2026-03-05 22:56:12'),
(2, 5, 'System Notice', 'Database populated.', NULL, 0, '2026-03-05 22:56:12'),
(3, 6, 'System Notice', 'Database populated.', NULL, 0, '2026-03-05 22:56:12'),
(4, 7, 'System Notice', 'Database populated.', NULL, 0, '2026-03-05 22:56:12'),
(5, 8, 'System Notice', 'Database populated.', NULL, 0, '2026-03-05 22:56:12');

-- --------------------------------------------------------

--
-- Table structure for table `opportunities`
--

CREATE TABLE `opportunities` (
  `id` int(11) NOT NULL,
  `training_supervisor_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `requirements` text DEFAULT NULL,
  `goals` text DEFAULT NULL,
  `learning_outcomes` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('open','closed','filled') DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `opportunities` (`id`, `training_supervisor_id`, `title`, `description`, `requirements`, `goals`, `learning_outcomes`, `start_date`, `end_date`, `deadline`, `status`, `created_at`) VALUES
(1, 9, 'Web Development Intern', 'Backend focused PHP project.', 'PHP/SQL', 'Build API', 'PHP Proficient', '2026-06-01', '2026-08-31', '2026-05-15', 'closed', '2026-03-05 22:56:12'),
(2, 10, 'Cyber Security Trainee', 'Monitor and audit systems.', 'Basic Security', 'Audit knowledge', 'Audit skills', '2026-07-01', '2026-09-30', '2026-06-01', 'open', '2026-03-05 22:56:12'),
(3, 11, 'Flutter Developer Intern', 'UI/UX with Flutter.', 'Dart/Flutter', 'Build App', 'Mobile dev', '2026-06-15', '2026-08-15', '2026-05-30', 'open', '2026-03-05 22:56:12');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `opportunity_id` int(11) NOT NULL,
  `type` enum('weekly','final','midterm') NOT NULL,
  `title` varchar(200) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `submission_date` datetime DEFAULT current_timestamp(),
  `status` enum('pending','evaluated','late') DEFAULT 'pending',
  `score` int(11) DEFAULT NULL CHECK (`score` >= 0 and `score` <= 100),
  `feedback` text DEFAULT NULL,
  `evaluated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `reports` (`id`, `student_id`, `opportunity_id`, `type`, `title`, `file_path`, `submission_date`, `status`, `score`, `feedback`, `evaluated_by`) VALUES
(1, 4, 1, 'weekly', 'Week 1 Progress', 'reports/w1.pdf', '2026-03-06 00:56:12', 'evaluated', 95, NULL, NULL),
(2, 4, 1, 'final', 'Final Training Report', 'reports/final.pdf', '2026-03-06 00:56:12', 'evaluated', 92, NULL, NULL),
(3, 6, 2, 'weekly', 'Week 1 Progress', 'reports/w1.pdf', '2026-03-06 00:56:12', 'evaluated', 95, NULL, NULL),
(4, 6, 2, 'final', 'Final Training Report', 'reports/final.pdf', '2026-03-06 00:56:12', 'evaluated', 92, NULL, NULL),
(5, 7, 3, 'weekly', 'Week 1 Progress', 'reports/w1.pdf', '2026-03-06 00:56:12', 'evaluated', 95, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `user_id` int(11) NOT NULL,
  `academic_id` varchar(20) NOT NULL,
  `university_id` int(11) DEFAULT NULL,
  `academic_supervisor_id` int(11) DEFAULT NULL,
  `specialization` varchar(100) NOT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `cv_file_path` varchar(255) DEFAULT NULL,
  `is_synced` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `students` (`user_id`, `academic_id`, `university_id`, `academic_supervisor_id`, `specialization`, `gpa`, `address`, `cv_file_path`, `is_synced`) VALUES
(4, '1000001', 1, 19, 'Information Technology', 4.00, NULL, NULL, 1),
(5, '1000002', 1, NULL, 'Information Technology', 4.50, NULL, NULL, 0),
(6, '1000003', 1, 19, 'Information Technology', 4.50, NULL, NULL, 1),
(7, '1000004', 1, NULL, 'Information Technology', 4.50, NULL, NULL, 0),
(8, '1000005', 1, NULL, 'Information Technology', 4.50, NULL, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `training_supervisors`
--

CREATE TABLE `training_supervisors` (
  `user_id` int(11) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `location` varchar(255) NOT NULL,
  `website` varchar(255) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `company_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `position` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Demo companies are fictitious; any resemblance to real organizations is coincidental.
INSERT INTO `training_supervisors` (`user_id`, `company_name`, `location`, `website`, `logo_path`, `profile_image`, `company_status`, `position`, `department`) VALUES
(9, 'NovaTech Industries', 'Dhahran', NULL, NULL, NULL, 'approved', 'Manager', 'IT'),
(10, 'Horizon Telecom', 'Riyadh', NULL, NULL, NULL, 'approved', 'Dev Lead', 'Software'),
(11, 'Bright Digital Solutions', 'Riyadh', NULL, NULL, NULL, 'approved', 'HR', 'Digital');

-- --------------------------------------------------------

--
-- Table structure for table `universities`
--

CREATE TABLE `universities` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Demo university is fictitious.
INSERT INTO `universities` (`id`, `user_id`, `name`, `location`, `created_at`) VALUES
(1, 15, 'Al-Noor University', 'Jeddah', '2026-03-05 22:56:12');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('student','training_supervisor','academic_supervisor','university_admin','company_admin') NOT NULL,
  `status` tinyint(4) DEFAULT 0 COMMENT '0: Pending, 1: Active, 2: Rejected, 3: Suspended',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- All names, emails, and phone numbers below are synthetic demo data.
-- `password_hash` values are placeholders only (NOT valid bcrypt hashes /
-- NOT usable credentials) -- create real accounts via the sign-up flow.
INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `phone`, `role`, `status`, `created_at`) VALUES
(4, 'student1@student.trainlink.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo Student One', NULL, 'student', 1, '2026-03-05 22:56:12'),
(5, 'student2@student.trainlink.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo Student Two', '0500000101', 'student', 1, '2026-03-05 22:56:12'),
(6, 'student3@student.trainlink.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo Student Three', NULL, 'student', 1, '2026-03-05 22:56:12'),
(7, 'student4@student.trainlink.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo Student Four', NULL, 'student', 1, '2026-03-05 22:56:12'),
(8, 'student5@student.trainlink.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo Student Five', NULL, 'student', 1, '2026-03-05 22:56:12'),
(9, 'hr@novatech.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'NovaTech Admin', NULL, 'training_supervisor', 1, '2026-03-05 22:56:12'),
(10, 'hr@horizontelecom.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Horizon Telecom Admin', NULL, 'training_supervisor', 1, '2026-03-05 22:56:12'),
(11, 'talent@brightdigital.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Bright Digital Admin', NULL, 'training_supervisor', 1, '2026-03-05 22:56:12'),
(15, 'admin@alnoor.edu.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo University Admin', '0500000102', 'university_admin', 1, '2026-03-06 11:45:03'),
(19, 'academic@alnoor.edu.example', 'PLACEHOLDER_HASH_NOT_A_REAL_CREDENTIAL', 'Demo Academic Supervisor', '0500000103', 'academic_supervisor', 1, '2026-03-13 02:12:37');

-- --------------------------------------------------------

--
-- Table structure for table `visits`
--

CREATE TABLE `visits` (
  `id` int(11) NOT NULL,
  `academic_supervisor_id` int(11) NOT NULL,
  `training_supervisor_id` int(11) NOT NULL,
  `scheduled_date` datetime NOT NULL,
  `status` enum('upcoming','completed','cancelled') DEFAULT 'upcoming',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

ALTER TABLE `academic_supervisors`
  ADD PRIMARY KEY (`user_id`);

ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `opportunity_id` (`opportunity_id`);

ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

ALTER TABLE `company_ratings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `training_supervisor_id` (`training_supervisor_id`),
  ADD KEY `opportunity_id` (`opportunity_id`);

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `opportunities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `training_supervisor_id` (`training_supervisor_id`);

ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `opportunity_id` (`opportunity_id`),
  ADD KEY `evaluated_by` (`evaluated_by`);

ALTER TABLE `students`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `academic_id` (`academic_id`),
  ADD KEY `university_id` (`university_id`),
  ADD KEY `academic_supervisor_id` (`academic_supervisor_id`);

ALTER TABLE `training_supervisors`
  ADD PRIMARY KEY (`user_id`);

ALTER TABLE `universities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_university_user` (`user_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `visits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `academic_supervisor_id` (`academic_supervisor_id`),
  ADD KEY `training_supervisor_id` (`training_supervisor_id`);

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

ALTER TABLE `company_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `opportunities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `universities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

ALTER TABLE `visits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- Constraints for dumped tables
--

ALTER TABLE `academic_supervisors`
  ADD CONSTRAINT `academic_supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`opportunity_id`) REFERENCES `opportunities` (`id`) ON DELETE CASCADE;

ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `company_ratings`
  ADD CONSTRAINT `company_ratings_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `company_ratings_ibfk_2` FOREIGN KEY (`training_supervisor_id`) REFERENCES `training_supervisors` (`user_id`),
  ADD CONSTRAINT `company_ratings_ibfk_3` FOREIGN KEY (`opportunity_id`) REFERENCES `opportunities` (`id`);

ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `opportunities`
  ADD CONSTRAINT `opportunities_ibfk_1` FOREIGN KEY (`training_supervisor_id`) REFERENCES `training_supervisors` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_2` FOREIGN KEY (`opportunity_id`) REFERENCES `opportunities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reports_ibfk_3` FOREIGN KEY (`evaluated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`university_id`) REFERENCES `universities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `students_ibfk_3` FOREIGN KEY (`academic_supervisor_id`) REFERENCES `academic_supervisors` (`user_id`) ON DELETE SET NULL;

ALTER TABLE `training_supervisors`
  ADD CONSTRAINT `training_supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `universities`
  ADD CONSTRAINT `fk_university_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `visits`
  ADD CONSTRAINT `visits_ibfk_1` FOREIGN KEY (`academic_supervisor_id`) REFERENCES `academic_supervisors` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `visits_ibfk_2` FOREIGN KEY (`training_supervisor_id`) REFERENCES `training_supervisors` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
