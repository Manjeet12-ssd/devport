export const profile = {
  brand: 'DevPort',
  name: 'Manjeet Singh',
  role: 'Full-Stack Web Developer',
  tagline:
    'Building reliable, responsive web applications across modern JavaScript frameworks, PHP/Laravel backends, and relational databases.',
  location: 'India · Available for Remote & Freelance',
  email: 'manjeetsingh2632@gmail.com',
  github: 'https://github.com/Manjeet12-ssd',
  linkedin: 'https://www.linkedin.com/in/manjeet-singh-3590471ba/',
  availability: 'Open to full-time roles & freelance projects',
  yearsExperience: '3+',
  projectsDelivered: '20+',
  workspaceImage: './images/developer-workspace.jpg',
  aboutParagraphs: [
    'I am a full-stack web developer who enjoys turning complex requirements into clean, fast, and maintainable web applications. Whether building an interactive single-page app or a rock-solid server-rendered system, I care deeply about usability, clean code, and performance.',
    'My daily toolkit spans both classic and modern web stacks—from semantic HTML, CSS, JavaScript, jQuery, and AJAX to component-driven UIs with React and Vue, scalable backends with PHP, Laravel, Node.js, and Express.js, and structured data modeling in MySQL and PostgreSQL.',
  ],
};

export const skillCategories = [
  { id: 'all', label: 'All Technologies' },
  { id: 'frontend', label: 'Frontend' },
  { id: 'backend', label: 'Backend & APIs' },
  { id: 'database', label: 'Databases & Tools' },
];

export const skills = [
  {
    name: 'HTML5',
    category: 'frontend',
    level: 'Core',
    summary: 'Semantic markup, accessibility, and SEO-friendly document structure.',
    color: '#e34f26',
  },
  {
    name: 'CSS3',
    category: 'frontend',
    level: 'Core',
    summary: 'Responsive Flexbox/Grid layouts, animations, and custom design systems.',
    color: '#264de4',
  },
  {
    name: 'JavaScript',
    category: 'frontend',
    level: 'Core',
    summary: 'Modern ES6+, async/await, DOM manipulation, and modular client logic.',
    color: '#f7df1e',
  },
  {
    name: 'React',
    category: 'frontend',
    level: 'Primary',
    summary: 'Reusable components, hooks, state management, and fast SPA interfaces.',
    color: '#61dafb',
  },
  {
    name: 'Vue.js',
    category: 'frontend',
    level: 'Proficient',
    summary: 'Reactive components, directives, and clean progressive web interfaces.',
    color: '#42b883',
  },
  {
    name: 'jQuery',
    category: 'frontend',
    level: 'Proficient',
    summary: 'Rapid DOM scripting, event handling, and maintaining legacy web UIs.',
    color: '#0769ad',
  },
  {
    name: 'AJAX',
    category: 'frontend',
    level: 'Core',
    summary: 'Asynchronous data fetching, live form submissions, and partial updates.',
    color: '#38bdf8',
  },
  {
    name: 'PHP',
    category: 'backend',
    level: 'Core',
    summary: 'Server-side scripting, OOP architecture, sessions, and form processing.',
    color: '#777bb4',
  },
  {
    name: 'Laravel',
    category: 'backend',
    level: 'Primary',
    summary: 'MVC apps, Eloquent ORM, Blade templates, auth, and RESTful APIs.',
    color: '#ff2d20',
  },
  {
    name: 'Node.js',
    category: 'backend',
    level: 'Primary',
    summary: 'Non-blocking JavaScript runtime for scalable backend services.',
    color: '#339933',
  },
  {
    name: 'Express.js',
    category: 'backend',
    level: 'Primary',
    summary: 'Lightweight REST APIs, middleware pipelines, and route architecture.',
    color: '#94a3b8',
  },
  {
    name: 'MySQL',
    category: 'database',
    level: 'Core',
    summary: 'Relational schema design, joins, indexing, and query optimization.',
    color: '#4479a1',
  },
  {
    name: 'PostgreSQL',
    category: 'database',
    level: 'Proficient',
    summary: 'Advanced SQL queries, constraints, transactions, and data integrity.',
    color: '#336791',
  },
  {
    name: 'Git & REST APIs',
    category: 'database',
    level: 'Workflow',
    summary: 'Version control, JSON APIs, authentication, and deployment workflows.',
    color: '#f05032',
  },
];

export const projectFilters = [
  { id: 'all', label: 'All Projects' },
  { id: 'react-node', label: 'React / Node.js' },
  { id: 'php-laravel', label: 'PHP / Laravel' },
  { id: 'vue-ajax', label: 'Vue / jQuery & AJAX' },
];

export const projects = [
  {
    id: 'clinic-portal',
    title: 'CareFlow Clinic Management',
    category: 'php-laravel',
    image: './images/project-careflow.jpg',
    imageAlt: 'CareFlow clinic appointment and patient queue dashboard preview',
    description:
      'A full-featured appointment, patient record, and billing portal built with Laravel Blade, AJAX live search, and a normalized MySQL database.',
    stack: ['PHP', 'Laravel', 'MySQL', 'jQuery', 'AJAX', 'CSS3'],
    highlights: ['Role-based access control', 'Instant AJAX patient lookup', 'Automated invoice PDFs'],
    demoUrl: '/projects/clinic-portal',
    architecture:
      'Built on Laravel MVC with Blade server-rendered views, jQuery/AJAX live patient lookup, role-based middleware, and a normalized MySQL schema for appointments and billing.',
    repoUrl: 'https://github.com/Manjeet12-ssd',
  },
  {
    id: 'taskpulse-saas',
    title: 'TaskPulse Team Workspace',
    category: 'react-node',
    image: './images/project-taskpulse.jpg',
    imageAlt: 'TaskPulse SaaS kanban board interface preview',
    description:
      'A collaborative project tracker with clean status boards, RESTful Express APIs, JWT authentication, and PostgreSQL persistence.',
    stack: ['React', 'Node.js', 'Express.js', 'PostgreSQL', 'JavaScript'],
    highlights: ['Modular React hooks UI', 'Express REST API layer', 'PostgreSQL relational schema'],
    demoUrl: '/projects/taskpulse-saas',
    architecture:
      'Decoupled React SPA communicating with a Node.js + Express.js REST API, secured with JWT authentication and backed by relational PostgreSQL tables and transactions.',
    repoUrl: 'https://github.com/Manjeet12-ssd',
  },
  {
    id: 'shopvue-store',
    title: 'ShopVue Inventory & Storefront',
    category: 'vue-ajax',
    image: './images/project-shopvue.jpg',
    imageAlt: 'ShopVue e-commerce storefront and inventory analytics preview',
    description:
      'Responsive e-commerce catalog and admin dashboard featuring dynamic cart state in Vue.js, Express endpoints, and MySQL inventory tracking.',
    stack: ['Vue.js', 'HTML5', 'CSS3', 'Node.js', 'Express.js', 'MySQL'],
    highlights: ['Reactive cart & filters', 'Fast checkout validation', 'Stock level alerts'],
    demoUrl: '/projects/shopvue-store',
    architecture:
      'Reactive Vue.js storefront paired with Express.js REST endpoints and MySQL stock-level triggers for fast product filtering and real-time inventory updates.',
    repoUrl: 'https://github.com/Manjeet12-ssd',
  },
  {
    id: 'quickdesk-cms',
    title: 'QuickDesk Support & CMS',
    category: 'vue-ajax',
    image: './images/project-quickdesk.jpg',
    imageAlt: 'QuickDesk support ticket and CMS admin dashboard preview',
    description:
      'Lightweight support ticketing and content dashboard using vanilla JavaScript, jQuery, AJAX polling, and a clean PHP/MySQL backend.',
    stack: ['HTML5', 'CSS3', 'JavaScript', 'jQuery', 'AJAX', 'PHP', 'MySQL'],
    highlights: ['Zero-reload ticket updates', 'Clean responsive admin UI', 'Secure prepared queries'],
    demoUrl: '/projects/quickdesk-cms',
    architecture:
      'Classic fast-loading PHP backend with prepared MySQL queries, paired with jQuery and AJAX polling for zero-reload support ticket updates.',
    repoUrl: 'https://github.com/Manjeet12-ssd',
  },
];

export const services = [
  {
    step: '01',
    title: 'Frontend Interfaces',
    description:
      'Pixel-clean, responsive layouts using HTML5, CSS3, JavaScript, React, Vue.js, and jQuery/AJAX for smooth interactions.',
  },
  {
    step: '02',
    title: 'Backend & API Engineering',
    description:
      'Secure server-side logic, authentication, and RESTful APIs built with PHP, Laravel, Node.js, and Express.js.',
  },
  {
    step: '03',
    title: 'Database Architecture',
    description:
      'Well-structured schemas, indexing, migrations, and reliable queries powered by MySQL and PostgreSQL.',
  },
  {
    step: '04',
    title: 'End-to-End Delivery',
    description:
      'From initial wireframes and database modeling to testing, bug fixing, and production deployment.',
  },
];

export const projectTypes = [
  'Full-Stack Web Application',
  'Frontend UI (React / Vue / JS)',
  'Backend & API (PHP / Laravel / Node.js)',
  'Database Design (MySQL / PostgreSQL)',
  'Maintenance & Bug Fixes',
];
