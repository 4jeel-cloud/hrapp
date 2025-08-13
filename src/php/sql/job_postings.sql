CREATE TABLE IF NOT EXISTS `job_postings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `department` varchar(100) NOT NULL,
  `location` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `requirements` text NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert some sample jobs
INSERT INTO `job_postings` (`title`, `department`, `location`, `description`, `requirements`, `status`) VALUES
('Senior Software Engineer', 'IT', 'Remote', 'Looking for an experienced software engineer to join our team.', '5+ years of experience, PHP, MySQL, JavaScript', 'open'),
('HR Manager', 'HR', 'New York', 'Seeking an HR manager to oversee our HR operations.', 'Bachelor\'s degree, 3+ years HR experience', 'open'),
('Financial Analyst', 'Finance', 'Chicago', 'Join our finance team as a financial analyst.', 'Bachelor\'s in Finance, 2+ years experience', 'open'),
('Marketing Specialist', 'Marketing', 'Los Angeles', 'Help us grow our brand presence.', 'Marketing degree, social media experience', 'open'); 