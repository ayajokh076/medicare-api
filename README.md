# MediCare – Clinic Management System

A web-based clinic management application designed to simplify the daily operations of a medical clinic.

## About the Project

MediCare is a full-stack application that helps manage patients, doctors, appointments, consultations, medical records, invoices, payments, and notifications.

The application includes role-based access control to provide different permissions for each type of user.

## Technologies Used

### Backend
- PHP
- Laravel
- MySQL
- Laravel Sanctum (Authentication)

### Frontend
- React.js
- Vite
- JavaScript
- Axios
- React Router
- Lucide React

## Main Features

- Authentication and authorization
- User management
- Patient management
- Doctor management
- Appointment management
- Consultation management
- Medical records management
- Invoice management
- Payment tracking
- Notifications
- Role-based access control

## User Roles

- **Admin:** Full system administration.
- **Médecin:** Patient follow-up, appointments, consultations and medical records.
- **Réceptionniste:** Patient registration, appointments and financial management.
- **Patient:** Access to personal information, appointments and notifications.

## Project Structure

```text
MediCare/
├── medicare-api/
│   ├── app/
│   ├── database/
│   ├── routes/
│   └── ...
│
└── medicare-frontend/
    ├── src/
    │   ├── components/
    │   ├── context/
    │   ├── pages/
    │   └── services/
    └── ...
```

## Installation

### Backend

```bash
cd medicare-api
composer install
cp .env.example .env
php artisan key:generate
```

Configure your MySQL database in the `.env` file, then run:

```bash
php artisan migrate --seed
php artisan serve
```

### Frontend

```bash
cd medicare-frontend
npm install
npm run dev
```

## Local Development

- Backend: http://127.0.0.1:8000
- Frontend: http://localhost:5173

## Project Status

Developed as a full-stack portfolio project.

## Author

Developed as a web development project.
