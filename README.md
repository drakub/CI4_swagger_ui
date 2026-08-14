# CodeIgniter 4 Swagger UI Integration

This project demonstrates how to integrate **Swagger UI (OpenAPI 3.0)** into a **CodeIgniter 4 (CI4)** application to provide **modern, interactive API documentation**.

The goal of this project is to show a **simple, clean, and reusable approach** to documenting REST APIs in CI4 using Swagger, making APIs easier to understand, test, and maintain.

---
## Server Requirements
PHP version 8.1 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library

---

## Features

- CodeIgniter 4 RESTful API setup
- Swagger UI for interactive API documentation
- OpenAPI 3.0 specification
- Centralized API documentation using `swagger.json` which is automatically generated
- Easy to extend for real-world projects
- Developer-friendly and framework-aligned structure

---

## Technologies Used

- **PHP 8.1**
- **CodeIgniter 4.6.4**
- **Swagger UI**
- **OpenAPI 3.0**
- **Composer**

---
##  Project Structure (Key Files)
```
app/
├── Controllers/
│ └── Api/
│ └──── SwaggerDocGenerator.php
├── Config/
│ └── Routes.php
└── Views/
└──── swagger/
└────── index.php
public/
└── swagger/
└──── swagger-initializer.js
```

## Project Setup

### 1. Clone the Repository
```bash
  git clone https://github.com/drakub/CI4_swagger_ui.git
```

### 2. Install dependencies

- Change to the project root using (where the project has been cloned)
```bash
  cd project_root
```
- Install composer as the package manager

```bash
  composer install
```

- Install the swagger annotations

```bash
   composer require zircote/swagger-php doctrine/annotations
```

### 3. Run the Application

- Start your webserver (Apache, Nginx, etc)

- Enter the swagger URL in browser as follows:

> http://localhost/project_name/public/index.php/docs


Screen Shot Below

![img.png](img.png)

Login Process:
Summary of Data Flow:
1. Filter calls AuthFactory.
2. AuthFactory returns App/Server info (stored in ApiRegistry::$app).
3. Filter checks for X-TOKEN header. If found, it finds the User (stored in ApiRegistry::$userData).
4. Dispatcher pushes ApiRegistry into the Action Handler and initializes AppUser.
5. Action Handler executes logic.