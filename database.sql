-- Database: `sip_bimanting`
-- 
-- Structure for table `posyandu`
-- 

CREATE TABLE `posyandu` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` text,
  `village` varchar(100),
  `district` varchar(100),
  `regency` varchar(100),
  `province` varchar(100),
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 
-- Structure for table `users`
-- 

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `role` enum('kader', 'koordinator', 'pkm') NOT NULL,
  `posyandu_id` int(11) NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`posyandu_id`) REFERENCES `posyandu`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 
-- Structure for table `pendampingan_forms`
-- 

CREATE TABLE `pendampingan_forms` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `posyandu_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `mother_initials` varchar(10) NOT NULL,
  `child_age_months` int(11) NOT NULL,
  `feeding_schedule` tinyint(1) NOT NULL,
  `accompanied_feeding` tinyint(1) NOT NULL,
  `no_force_feeding` tinyint(1) NOT NULL,
  `varied_menu` tinyint(1) NOT NULL,
  `child_response` enum('enthusiastic', 'normal', 'rejecting') NOT NULL,
  `feedback_type` enum('positive_reinforcement', 'light_correction') NOT NULL,
  `feedback_notes` text NULL,
  `follow_up_action` enum('repeat_accompaniment', 'sufficient') NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`posyandu_id`) REFERENCES `posyandu`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 
-- Insert sample data
-- 

INSERT INTO `posyandu` (`name`, `address`, `village`, `district`, `regency`, `province`) VALUES
('Posyandu Mawar', 'Jl. Mawar No. 1', 'Sukamaju', 'Cibeureum', 'Tasikmalaya', 'Jawa Barat'),
('Posyandu Melati', 'Jl. Melati No. 5', 'Sukaraja', 'Cipatujah', 'Tasikmalaya', 'Jawa Barat');

INSERT INTO `users` (`name`, `email`, `password`, `role`, `posyandu_id`, `is_active`) VALUES
('Admin PKM', 'admin@pkm.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pkm', NULL, 1),
('Kader 1', 'kader1@posyandu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kader', 1, 1),
('Koordinator 1', 'koor1@posyandu.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'koordinator', 1, 1);

-- Password default untuk semua akun adalah 'password'
-- Hash password dihasilkan dari password_hash('password', PASSWORD_DEFAULT)