<?php
/**
 * Career content that rarely changes.
 * Edit the arrays below to update Experience, Education, Skills and Publications.
 * (Projects, photo, resume, bio and contact links are edited from the admin panel.)
 */

const EXPERIENCE = [
    [
        'role'     => 'Data Science and Product Specialist, GenAI',
        'company'  => 'Handshake AI',
        'location' => 'Remote',
        'period'   => 'Jun 2026 – Present',
        'current'  => true,
        'points'   => [
            'Evaluate the performance, accuracy and quality of Generative AI and large language model (LLM) applications using structured data-science assessment techniques.',
            'Analyze AI-generated outputs and product performance data to identify defects, inconsistencies and areas for improvement, contributing to better model reliability and user experience.',
            'Design and run structured testing and QA protocols across AI-powered applications, assessing model behavior, prompt responses and system performance against defined requirements.',
        ],
        'tags'     => ['LLM Evaluation', 'GenAI', 'QA Protocols', 'Data Analysis'],
    ],
    [
        'role'     => 'Data Science and Product Specialist, GenAI',
        'company'  => 'FordNetAI',
        'location' => 'Hudsonville, MI (Hybrid)',
        'period'   => 'Mar 2026 – Jun 2026',
        'current'  => false,
        'points'   => [
            'Executed software testing and quality assurance across AI-powered applications and internal tools.',
            'Analyzed product performance data and identified defects to improve system reliability and user experience.',
            'Collaborated with engineering and product teams to test new AI features, document findings and streamline release readiness through iterative feedback.',
        ],
        'tags'     => ['AI Products', 'Software Testing', 'Product Analytics'],
    ],
    [
        'role'     => 'Spatial Data Analyst',
        'company'  => 'World Bank',
        'location' => 'Nairobi, Kenya',
        'period'   => 'May 2025 – Dec 2025',
        'current'  => false,
        'points'   => [
            'Built and managed large-scale data processing pipelines integrating telecommunications, infrastructure and sonar datasets using Python, ArcPy and NumPy.',
            'Automated geospatial workflows, reducing 3D network preparation time by 30% and accelerating project delivery.',
        ],
        'tags'     => ['Python', 'ArcPy', 'NumPy', 'Pipelines', 'Automation'],
    ],
    [
        'role'     => 'Geospatial Developer / Engineer',
        'company'  => 'Geometer Surveys',
        'location' => 'Nairobi, Kenya',
        'period'   => 'Sep 2022 – Dec 2024',
        'current'  => false,
        'points'   => [
            'Engineered LiDAR and laser-scanning data pipelines to produce high-precision BIM and as-built models for 13 apartment complexes (1,000+ units).',
            'Automated point-cloud processing and spatial data workflows, reducing manual effort and improving the accuracy and consistency of geospatial deliverables.',
        ],
        'tags'     => ['LiDAR', 'Point Clouds', 'BIM', 'AutoCAD', 'Photogrammetry'],
    ],
];

const EDUCATION = [
    [
        'degree'   => 'M.S. Data Science and Analytics',
        'school'   => 'Grand Valley State University',
        'location' => 'Allendale, MI',
        'period'   => 'Jan 2026 – Dec 2027 (expected)',
        'details'  => 'Coursework: Data Engineering · Machine Learning · Statistical Computing and Graphics with R · Multivariate Data Analysis · Information Visualization · Statistical Modelling and Regression',
        'icon'     => 'bi-mortarboard',
    ],
    [
        'degree'   => 'Software Engineering — Back-End Specialization',
        'school'   => 'Holberton School (ALX)',
        'location' => 'San Francisco, CA',
        'period'   => 'Completed Jul 2025',
        'details'  => 'Intensive, project-based programme in back-end development, systems and software engineering.',
        'icon'     => 'bi-code-square',
    ],
    [
        'degree'   => 'B.Tech. Geospatial Engineering',
        'school'   => 'The Technical University of Kenya',
        'location' => 'Nairobi, Kenya',
        'period'   => 'Sep 2018 – Dec 2023',
        'details'  => 'Surveying and geospatial sciences: geodesy, GIS, photogrammetry, remote sensing and cartography.',
        'icon'     => 'bi-globe2',
    ],
    [
        'degree'   => 'Software & Mobile App Development',
        'school'   => 'Inceptor College, Nairobi',
        'location' => 'Nairobi, Kenya',
        'period'   => 'Mar 2023 – Mar 2024',
        'details'  => 'Grade: Advanced. HTML, CSS, Bootstrap, PHP, Java, Android, Python and unit testing.',
        'icon'     => 'bi-phone',
    ],
];

const TRAINING = [
    ['title' => 'GIS for Quantitative Spatial Data Analysis', 'org' => 'Wheeler Institute for Business and Development, London', 'year' => '2023', 'note' => 'GeoPandas in Google Colab, QGIS, Google Earth Engine'],
    ['title' => 'ICG-GNSS Workshop',                         'org' => 'The University of Tokyo',                                'year' => '2023', 'note' => 'Geographic information science and satellite navigation'],
    ['title' => 'Data Science',                              'org' => 'Udemy',                                                  'year' => '2024', 'note' => 'Data science and computer science foundations'],
    ['title' => 'High School Certificate',                   'org' => 'Maseno School',                                          'year' => '2017', 'note' => 'Community Service Captain'],
];

const SKILLS = [
    ['group' => 'Programming & Data',        'icon' => 'bi-terminal',          'items' => ['Python', 'SQL', 'R', 'NumPy', 'Pandas', 'APIs', 'PHP', 'Java']],
    ['group' => 'Machine Learning & AI',     'icon' => 'bi-cpu',               'items' => ['Machine Learning', 'Generative AI', 'LLMs', 'LLM Evaluation', 'Model Deployment', 'MLOps', 'Deep Learning']],
    ['group' => 'Big Data & Engineering',    'icon' => 'bi-diagram-3',         'items' => ['Apache Spark', 'PySpark', 'Spark SQL', 'ETL Pipelines', 'Parquet', 'Data Quality']],
    ['group' => 'Geospatial & Remote Sensing','icon' => 'bi-globe-americas',   'items' => ['ArcGIS / ArcPy', 'QGIS', 'Google Earth Engine', 'GeoPandas', 'Landsat / Sentinel-2', 'GNSS']],
    ['group' => '3D & Computer Vision',      'icon' => 'bi-box',               'items' => ['OpenCV', 'Image Processing', 'LiDAR', 'Photogrammetry', 'Point Clouds', 'Open3D', 'Blender', 'AutoCAD']],
    ['group' => 'Cloud, BI & Research',      'icon' => 'bi-cloud',             'items' => ['AWS', 'Microsoft Azure', 'Google Cloud', 'Tableau', 'Power BI', 'Experimental Design', 'Statistical Analysis']],
];

const PUBLICATIONS = [
    [
        'authors' => 'Oluoch, O. S., Oketch, O. M., Odoyo, O. D., & Ondiwa, M. S.',
        'year'    => '2025',
        'title'   => 'Modeling Electronic Money Transaction Fraud Volumes in Kenya Using Generalised Autoregressive Conditional Heteroskedastic Model',
        'venue'   => 'European Journal of Economic and Financial Research, 8(7)',
        'url'     => '',
    ],
];

const HIGHLIGHTS = [
    ['value' => '4+',     'label' => 'Years in data & geospatial work'],
    ['value' => '1,000+', 'label' => 'Apartment units modeled from LiDAR'],
    ['value' => '30%',    'label' => 'Faster 3D network preparation'],
];
