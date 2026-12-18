# DevPort

Full-stack developer portfolio built with React, Vite, Framer Motion, and a PHP/MySQLi backend featuring a contact API, dynamic site settings, and an admin inbox.

## Tech Stack

- **Frontend:** React 19, Vite 6, React Router 7, Framer Motion, Lucide Icons
- **Backend:** PHP 8+, MySQL / MariaDB (`mysqli`)
- **Security:** CSRF token verification, same-origin checks, honeypot spam protection, per-IP rate limiting, Apache `.htaccess` file restrictions

## Project Structure

```text
DevPort/
├── api/                  # PHP backend endpoints & admin inbox
│   ├── .htaccess         # Blocks direct HTTP access to internal files
│   ├── config.example.php# Template for local backend configuration
│   ├── contact.php       # Contact form submission API
│   ├── csrf.php          # CSRF token endpoint
│   ├── db.php            # MySQLi connection, schema init & seeding
│   ├── inbox.php         # Admin dashboard / inbox
│   ├── security.php      # Security headers, sanitization & helpers
│   └── settings.php      # Public settings, skills & projects API
├── public/               # Static assets & favicon
├── src/                  # React frontend source
│   ├── components/       # UI sections & motion primitives
│   ├── context/          # Site settings context
│   ├── data/             # Default portfolio data
│   ├── pages/            # Route pages
│   ├── styles/           # Stylesheets
│   └── utils/            # Helper utilities
├── index.html
├── package.json
└── vite.config.js
```

## Local Setup

1. **Install frontend dependencies:**
   ```bash
   npm install
   ```

2. **Configure the PHP backend:**
   - Place or serve the project inside your Apache/XAMPP `htdocs` directory (e.g., `htdocs/DevPort`).
   - Copy `api/config.example.php` to `api/config.php`:
     ```bash
     cp api/config.example.php api/config.php
     ```
   - Generate an admin password hash and paste it into `api/config.php`:
     ```bash
     php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT);"
     ```
   - Update your MySQL credentials, email settings, and `allowed_hosts` in `api/config.php`.

3. **Start Apache and MySQL**, then run the Vite dev server (configured to proxy `/api` to `http://localhost/DevPort`):
   ```bash
   npm run dev
   ```
   The database (`devport_db`) and tables are created automatically on first API request.

4. **Build for production:**
   ```bash
   npm run build
   ```
   Output is generated in `dist/`.

## Notes

- `api/config.php`, `node_modules/`, and `dist/` are intentionally excluded from Git via `.gitignore`.
- Change the default admin password and review `allowed_hosts` before deploying publicly.
