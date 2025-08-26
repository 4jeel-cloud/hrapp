<?php
// Sample data for demo purposes when database is unavailable
// This provides realistic HR system data for GitHub hosting

// Sample job postings
function getSampleJobs() {
    return [
        [
            'id' => 1,
            'title' => 'Senior Software Engineer',
            'department' => 'Engineering',
            'location' => 'San Francisco, CA',
            'description' => 'Join our dynamic engineering team to build scalable web applications. You will work on cutting-edge technologies and collaborate with cross-functional teams to deliver high-quality software solutions.',
            'requirements' => 'Bachelor\'s degree in Computer Science or related field. 5+ years of experience in full-stack development. Proficiency in JavaScript, Python, and modern frameworks.',
            'salary_range' => '$120,000 - $160,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-01-15 10:00:00'
        ],
        [
            'id' => 2,
            'title' => 'Product Manager',
            'department' => 'Product',
            'location' => 'New York, NY',
            'description' => 'Lead product strategy and roadmap development for our core platform. Work closely with engineering, design, and business teams to deliver exceptional user experiences.',
            'requirements' => 'MBA or equivalent experience. 3+ years in product management. Strong analytical skills and experience with agile methodologies.',
            'salary_range' => '$110,000 - $140,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-01-20 14:30:00'
        ],
        [
            'id' => 3,
            'title' => 'UX/UI Designer',
            'department' => 'Design',
            'location' => 'Remote',
            'description' => 'Create intuitive and beautiful user interfaces for our web and mobile applications. Conduct user research and collaborate with product teams to solve complex design challenges.',
            'requirements' => 'Bachelor\'s degree in Design or related field. 4+ years of UX/UI design experience. Proficiency in Figma, Sketch, and prototyping tools.',
            'salary_range' => '$85,000 - $115,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-01-25 09:15:00'
        ],
        [
            'id' => 4,
            'title' => 'Data Scientist',
            'department' => 'Analytics',
            'location' => 'Austin, TX',
            'description' => 'Analyze large datasets to extract actionable insights and build predictive models. Work with machine learning algorithms and statistical methods to drive business decisions.',
            'requirements' => 'Master\'s degree in Data Science, Statistics, or related field. 3+ years of experience with Python, R, and SQL. Experience with machine learning frameworks.',
            'salary_range' => '$95,000 - $130,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-01 11:45:00'
        ],
        [
            'id' => 5,
            'title' => 'Marketing Specialist',
            'department' => 'Marketing',
            'location' => 'Los Angeles, CA',
            'description' => 'Develop and execute marketing campaigns across digital channels. Manage social media presence and create compelling content to drive brand awareness and customer engagement.',
            'requirements' => 'Bachelor\'s degree in Marketing or Communications. 2+ years of digital marketing experience. Knowledge of SEO, SEM, and social media platforms.',
            'salary_range' => '$60,000 - $80,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-05 16:20:00'
        ],
        [
            'id' => 6,
            'title' => 'DevOps Engineer',
            'department' => 'Engineering',
            'location' => 'Seattle, WA',
            'description' => 'Build and maintain CI/CD pipelines, manage cloud infrastructure, and ensure system reliability. Work with containerization and orchestration technologies.',
            'requirements' => 'Bachelor\'s degree in Computer Science or related field. 4+ years of DevOps experience. Proficiency in AWS, Docker, Kubernetes, and automation tools.',
            'salary_range' => '$105,000 - $135,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-08 13:10:00'
        ],
        [
            'id' => 7,
            'title' => 'Sales Representative',
            'department' => 'Sales',
            'location' => 'Chicago, IL',
            'description' => 'Drive revenue growth by identifying and closing new business opportunities. Build relationships with prospects and manage the entire sales cycle from lead to close.',
            'requirements' => 'Bachelor\'s degree preferred. 2+ years of B2B sales experience. Excellent communication skills and proven track record of meeting sales targets.',
            'salary_range' => '$70,000 - $90,000 + Commission',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-10 08:30:00'
        ],
        [
            'id' => 8,
            'title' => 'HR Business Partner',
            'department' => 'Human Resources',
            'location' => 'Denver, CO',
            'description' => 'Partner with business leaders to develop HR strategies that support organizational goals. Manage employee relations, talent development, and organizational change initiatives.',
            'requirements' => 'Bachelor\'s degree in HR or related field. 5+ years of HR experience. PHR or SHRM certification preferred. Strong interpersonal and problem-solving skills.',
            'salary_range' => '$80,000 - $100,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-12 15:45:00'
        ],
        [
            'id' => 9,
            'title' => 'Financial Analyst',
            'department' => 'Finance',
            'location' => 'Boston, MA',
            'description' => 'Perform financial analysis and modeling to support strategic business decisions. Prepare reports, forecasts, and budgets while ensuring accuracy and compliance.',
            'requirements' => 'Bachelor\'s degree in Finance, Accounting, or Economics. 3+ years of financial analysis experience. Advanced Excel skills and knowledge of financial modeling.',
            'salary_range' => '$75,000 - $95,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-15 12:00:00'
        ],
        [
            'id' => 10,
            'title' => 'Customer Success Manager',
            'department' => 'Customer Success',
            'location' => 'Remote',
            'description' => 'Ensure customer satisfaction and drive retention by building strong relationships with key accounts. Identify expansion opportunities and resolve customer issues proactively.',
            'requirements' => 'Bachelor\'s degree preferred. 3+ years of customer-facing experience. Strong communication skills and experience with CRM systems.',
            'salary_range' => '$65,000 - $85,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-18 10:15:00'
        ],
        [
            'id' => 11,
            'title' => 'Quality Assurance Engineer',
            'department' => 'Engineering',
            'location' => 'Portland, OR',
            'description' => 'Design and execute comprehensive testing strategies for web and mobile applications. Develop automated test suites and ensure product quality standards.',
            'requirements' => 'Bachelor\'s degree in Computer Science or related field. 3+ years of QA experience. Knowledge of automated testing tools and methodologies.',
            'salary_range' => '$80,000 - $105,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-20 14:20:00'
        ],
        [
            'id' => 12,
            'title' => 'Content Writer',
            'department' => 'Marketing',
            'location' => 'Remote',
            'description' => 'Create engaging content for various marketing channels including blog posts, social media, and email campaigns. Research industry trends and develop content strategies.',
            'requirements' => 'Bachelor\'s degree in English, Journalism, or related field. 2+ years of content writing experience. Strong writing skills and SEO knowledge.',
            'salary_range' => '$50,000 - $70,000',
            'job_type' => 'Full-time',
            'status' => 'open',
            'created_at' => '2024-02-22 09:30:00'
        ]
    ];
}

// Sample company statistics
function getSampleStats() {
    $jobs = getSampleJobs();
    $departments = array_unique(array_column($jobs, 'department'));
    $locations = array_unique(array_column($jobs, 'location'));
    
    return [
        'total_jobs' => count($jobs),
        'departments' => $departments,
        'locations' => $locations,
        'recent_postings' => 5,
        'total_departments' => count($departments),
        'total_locations' => count($locations)
    ];
}

// Get sample jobs with optional filtering
function getFilteredSampleJobs($search = '', $department = '', $location = '', $job_type = '') {
    $jobs = getSampleJobs();
    
    if (!empty($search)) {
        $jobs = array_filter($jobs, function($job) use ($search) {
            return stripos($job['title'], $search) !== false || 
                   stripos($job['description'], $search) !== false;
        });
    }
    
    if (!empty($department)) {
        $jobs = array_filter($jobs, function($job) use ($department) {
            return $job['department'] === $department;
        });
    }
    
    if (!empty($location)) {
        $jobs = array_filter($jobs, function($job) use ($location) {
            return $job['location'] === $location;
        });
    }
    
    if (!empty($job_type)) {
        $jobs = array_filter($jobs, function($job) use ($job_type) {
            return $job['job_type'] === $job_type;
        });
    }
    
    return array_values($jobs); // Re-index array
}

// Get recent sample jobs (for dashboard display)
function getRecentSampleJobs($limit = 5) {
    $jobs = getSampleJobs();
    // Sort by created_at descending
    usort($jobs, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    return array_slice($jobs, 0, $limit);
}
?>