# TICO System: Database & Navigation Logic

This document details the logical connection between the XAMPP database setup, the homepage navigation, and the product displays. It is designed to explain the "How" and "Why" of the system's architecture.

## 1. Database Setup Flow (XAMPP)

The database serves as the central repository for all product information and user credentials. Rather than hardcoding product details into HTML files, we store them in MySQL tables for dynamic retrieval.

### Step-by-Step Configuration

1.  **Start Services**: Open XAMPP Control Panel and start **Apache** (Web Server) and **MySQL** (Database Server).
2.  **Access Database Manager**: Go to `http://localhost/phpmyadmin`.
3.  **Create Database**:
    - Click **New**.
    - Enter database name: `tico_db`.
    - Click **Create**.
4.  **Import Structure**:
    - Select `tico_db`.
    - Go to the **Import** tab.
    - Choose the provided file: `database_setup.sql`.
    - Click **Import** to execute the script.

### Database Schema Logic

- **`categories` Table**: Stores the main equipment types (e.g., "Egg Production Equipment").
  - `id`: Unique identifier (1, 2, 3...)
  - `slug`: A URL-friendly name (e.g., 'egg', 'slaughter') used in links.
- **`products` Table**: Stores individual items.
  - `category_id`: Foreign key linking the product to a specific category.
- **`users` Table**: Stores customer login credentials (hashed passwords).

---

## 2. Homepage Button Linking

The Homepage (`index.html` or `index.php`) acts as the navigation hub. Instead of linking to static pages, buttons now point to a **dynamic** `categories.php` page, passing a specific signal (parameter) to tell the page what to load.

### Implementation Logic

- **Old Static Link**: `<a href="categories.html">` (Shows everything or relies on JavaScript)
- **New Dynamic Link**: `<a href="categories.php?category=egg">`

### How it works:

1.  **User Clicks**: The user clicks the "Egg Production Equipment" button.
2.  **URL Request**: The browser requests `categories.php` and attaches `?category=egg` to the end.
3.  **PHP Handling**: The server looks at the parameter `category=egg` to know that the user _only_ wants to see egg-related items.

**Example Code Update (Homepage):**

```html
<a href="categories.php?category=egg" class="icon-card">
  <i class="fa-solid fa-egg"></i>
  <span>Egg Production Equipment</span>
</a>
```

---

## 3. Category Page Behavior (`categories.php`)

The `categories.php` file is a reusable template. It does not contain hardcoded products. Instead, it "asks" the database for products based on the user's selection.

### Logic Flow

1.  **RECEIVE**: PHP captures the `category` value from the URL using `$_GET['category']`.
    - _Example_: `http://.../categories.php?category=slaughter` → PHP sees `'slaughter'`.
2.  **QUERY**: PHP connects to `tico_db` and runs a SQL query:
    - `SELECT * FROM categories WHERE slug = 'slaughter'` (Finds the category ID, e.g., 2)
    - `SELECT * FROM products WHERE category_id = 2` (Finds only slaughtering products)
3.  **DISPLAY**: PHP loops through the results and generates the HTML for each product card dynamically.

### Benefit

If you add a new product to the database, it automatically appears on the website without editing any code.

---

## 4. Authentication Flow

This module controls access to restricted features (like ordering or pricing details).

### Login Flow

1.  **Input**: User enters email/password on `login.php`.
2.  **Verification**: PHP checks the `users` table: `SELECT * FROM users WHERE email = ?`.
3.  **Success**:
    - Verifies password hash.
    - Starts a **Session** (`session_start()`).
    - Redirects to `index.php` or dashboard.
4.  **Failure**: Displays "Invalid credentials".

### Register Flow

1.  **Input**: User fills out details on `register.php`.
2.  **Insertion**: PHP inserts a new record into `users` with a hashed password (`password_hash()`).
3.  **Redirect**: Sends user to `login.php` to sign in.

---

## Project Structure (htdocs)

Ensure your folder `TICO system` is inside `C:\xampp\htdocs\`.

- `db_connection.php`: Connects to MySQL.
- `index.php` (or .html): Homepage.
- `categories.php`: Dynamic product catalog.
- `login.php` / `register.php`: Authentication.
- `style.css`: Shared styles.
