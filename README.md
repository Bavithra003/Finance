# FinanceAI — PHP + MySQL Backend

## File Structure

```
financeai/           ← your web root folder
├── database.sql     ← run once to create tables
├── config.php       ← DB credentials & shared helpers
├── auth.php         ← register / login
├── transactions.php ← CRUD for transactions
├── budget.php       ← get / upsert budget
├── goals.php        ← CRUD for savings goals
├── user.php         ← profile & settings
└── api.js           ← JS client (place next to your HTML)
```

---

## Setup Steps

### 1. Create the Database

Open phpMyAdmin or MySQL CLI and run:

```bash
mysql -u root -p < database.sql
```

### 2. Configure Credentials

Edit `config.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'financeai');
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_mysql_password');
define('JWT_SECRET', 'pick_a_long_random_string');
```

### 3. Set the API base URL

Edit `api.js` line 14:

```js
const BASE = 'http://localhost/financeai'; // or https://yourdomain.com/financeai
```

### 4. Include api.js in your HTML

Add before `</body>` in `finance_2_cleaned.html`:

```html
<script src="api.js"></script>
```

---

## API Reference

### Auth

| Method | URL                          | Body                                | Returns                 |
|--------|------------------------------|-------------------------------------|-------------------------|
| POST   | auth.php?action=register     | `{username, email, password}`       | `{token, user}`         |
| POST   | auth.php?action=login        | `{email, password}`                 | `{token, user}`         |

All other endpoints require: `Authorization: Bearer <token>`

---

### Transactions

| Method | URL                          | Body / Query                        | Returns                              |
|--------|------------------------------|-------------------------------------|--------------------------------------|
| GET    | transactions.php             | `?type=&category=&from=&to=&search=`| `{transactions[], summary{}}`        |
| POST   | transactions.php             | `{type,description,amount,category,date,note}` | new transaction object  |
| PUT    | transactions.php?id=5        | partial fields                      | `{updated: 5}`                       |
| DELETE | transactions.php?id=5        | —                                   | `{deleted: 5}`                       |

---

### Budget

| Method | URL         | Body                                                        |
|--------|-------------|-------------------------------------------------------------|
| GET    | budget.php  | —                                                           |
| POST   | budget.php  | `{total, savings, food, transport, shopping, entertainment}`|

---

### Goals

| Method | URL             | Body                               |
|--------|-----------------|------------------------------------|
| GET    | goals.php       | —                                  |
| POST   | goals.php       | `{name, target, saved, deadline}`  |
| PUT    | goals.php?id=3  | partial fields                     |
| DELETE | goals.php?id=3  | —                                  |

---

### User Profile

| Method | URL       | Body                                      |
|--------|-----------|-------------------------------------------|
| GET    | user.php  | —                                         |
| PUT    | user.php  | `{username?, currency?, theme?, password?}`|

---

## Example: JS fetch call

```js
// Login
const user = await API.auth.login('user@example.com', 'password123');

// Add a transaction
await API.transactions.create({
  type: 'expense',
  description: 'Grocery Shopping',
  amount: 1500,
  category: 'Food',
  date: '2026-05-17',
  note: 'Weekly groceries'
});

// Get all transactions with summary
const { transactions, summary } = await API.transactions.list({ type: 'expense' });

// Save budget
await API.budget.save({ total: 50000, savings: 10000, food: 8000,
                        transport: 3000, shopping: 5000, entertainment: 2000 });
```

---

## Security Notes for Production

- Set `JWT_SECRET` to a long random string (32+ chars).
- Restrict `Access-Control-Allow-Origin` in `config.php` to your actual domain.
- Use HTTPS.
- Create a dedicated MySQL user with only SELECT/INSERT/UPDATE/DELETE privileges (not root).
- Consider adding rate limiting (e.g. via nginx) on `auth.php`.
