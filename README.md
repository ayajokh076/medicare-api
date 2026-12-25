# MediCare – Clinic Management System

A full-stack web application for managing the daily operations of a medical clinic, developed using **Laravel**, **React.js**, and **MySQL**.

## About the Project

MediCare is a clinic management system designed to simplify administrative and medical operations through a centralized platform.

It allows clinic staff to manage patients, doctors, appointments, consultations, medical records, invoices, and payments.

The application uses role-based access control to ensure secure access according to each user's responsibilities.

## Technologies Used

### Backend
- PHP 8.2
- Laravel 12
- MySQL
- Laravel Sanctum
- REST API

### Frontend
- React.js
- Vite
- JavaScript
- Axios
- React Router DOM
- Lucide React
- CSS

## Main Features

- User authentication and authorization
- Role-based access control
- User management
- Patient management
- Doctor management
- Appointment scheduling and management
- Consultation management
- Medical records management
- Invoice management
- Payment tracking
- Notifications system
- Data validation and appointment conflict checking

## User Roles

- **Admin:** Full system administration.
- **Médecin:** Access to assigned patients, appointments, consultations, and medical records.
- **Réceptionniste:** Patient registration, appointment management, and payment operations.
- **Patient:** Access to personal appointments and notifications.

## Project Structure

```text
MediCare/
├── medicare-api/
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   └── Middleware/
│   │   ├── Models/
│   │   └── Notifications/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   └── tests/
│
└── medicare-frontend/
    └── src/
        ├── components/
        ├── context/
        ├── pages/
        └── services/
```

## Installation

### 1. Clone the Backend

```bash
git clone https://github.com/ayajokh076/medicare-api.git
cd medicare-api
```

### 2. Install Backend Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
copy .env.example .env
php artisan key:generate
```

Configure your MySQL database credentials in the `.env` file.

### 4. Run Migrations and Seeders

```bash
php artisan migrate --seed
```

### 5. Start Laravel Server

```bash
php artisan serve
```

Backend URL:

http://127.0.0.1:8000

### 6. Install the Frontend

In a separate terminal:

```bash
git clone https://github.com/ayajokh076/medicare-frontend.git
cd medicare-frontend
npm install
npm run dev
```

Frontend URL:

http://localhost:5173

## GitHub Repositories

- **Backend:** https://github.com/ayajokh076/medicare-api
- **Frontend:** https://github.com/ayajokh076/medicare-frontend

## Project Status

Completed – Full-stack clinic management portfolio project.

## Author

**Aya ELJOKH**

GitHub: https://github.com/ayajokh076