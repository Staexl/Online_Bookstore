# Online Bookstore

A full-stack, lightweight PHP and MySQL online bookstore management system featuring cart management, user authentication (admin/customer roles), book catalog browsing, order placement, and an automated replenishment system.

## 🛠️ Tech Stack & Features
- **Frontend**: Vanilla CSS + Responsive HTML templates
- **Backend**: Pure PHP (with PDO for prepared statements and SQL injection prevention)
- **Database**: MySQL (relational structure with custom triggers for stock safety and auto-replenishment)

## 📊 Database Schema Diagram

```mermaid
erDiagram
    users {
        int user_id PK
        varchar username UK
        varchar password_hash
        varchar fname
        varchar lname
        varchar email UK
        varchar phone
        text address
        enum role
        timestamp created_at
    }
    publishers {
        int publisher_id PK
        varchar name
        text address
        varchar phone
    }
    authors {
        int author_id PK
        varchar name UK
    }
    books {
        int book_id PK
        varchar isbn UK
        varchar title
        int publisher_id FK
        int year
        decimal price
        int stock_qty
        int threshold
        enum category
        varchar image_url
        text description
    }
    book_authors {
        int book_id PK, FK
        int author_id PK, FK
    }
    orders {
        int order_id PK
        int user_id FK
        timestamp order_date
        decimal total_amount
        enum status
    }
    order_items {
        int item_id PK
        int order_id FK
        int book_id FK
        int quantity
        decimal price_at_purchase
    }
    cart {
        int cart_id PK
        int user_id FK
        int book_id FK
        int quantity
        timestamp added_at
    }
    replenishment_orders {
        int replenishment_id PK
        int book_id FK
        int quantity
        timestamp order_date
        enum status
    }

    users ||--o{ orders : "places"
    users ||--o{ cart : "owns"
    publishers ||--o{ books : "publishes"
    books ||--o{ book_authors : "authored_by"
    authors ||--o{ book_authors : "writes"
    books ||--o{ cart : "in_cart"
    orders ||--o{ order_items : "contains"
    books ||--o{ order_items : "ordered_in"
    books ||--o{ replenishment_orders : "replenishes"
```

## ⚙️ Automated Triggers
- **`prevent_negative_stock`**: Prevents database updates that would reduce a book's stock quantity below 0.
- **`auto_replenish`**: Automatically creates a new replenishment order (10 units) when a book's stock falls below or equal to its threshold limit.

## 🚀 Setup Instructions
1. Import `sql/schema.sql` and `sql/insert_test_data.sql` into your MySQL instance.
2. Update the credentials in `config/db.php` if your local environment username or password differs from the defaults (`root` / empty password).
3. Start the PHP development server in the root of the project:
   ```bash
   php -S localhost:8000
   ```
4. Open `http://localhost:8000` in your web browser.
