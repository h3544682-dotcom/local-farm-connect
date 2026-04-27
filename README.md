# Local Farm Connect 🌽

Local Farm Connect is a robust, mobile-first Kenyan marketplace designed to connect local farmers directly with consumers. It features three distinct interfaces: a sleek **Buyer Marketplace**, an ultra-simple **Farmer Dashboard**, and a powerful **Admin Panel**.

---

## 🚀 Quick Start

### 1. Requirements
- PHP 8.2+
- Composer
- SQLite (or MySQL)
- Node.js & NPM

### 2. Installation
```bash
# Clone the repository
cd localfarmconnect

# Install dependencies
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Initialize Database
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link

# Start the servers
php artisan serve
npm run dev
```

---

## 🎭 User Roles & Credentials (Seed Data)

| Role | Login URL | Username / Phone | Password / PIN |
| :--- | :--- | :--- | :--- |
| **Admin** | `/admin/login` | `admin@example.com` | `password` |
| **Farmer** | `/login` (Farmer Tab) | `254711111111` | `1234` |
| **Buyer** | `/login` (Buyer Tab) | `254722222222` | `password` |

---

## 📱 Buyer Panel Features (`/buyer/*`)

The buyer interface is designed for high conversion and ease of use.

- **Dashboard**: Live search, category filters, and farm location filtering.
- **Product Details**: 
    - **Voice Notes**: Listen to farmers describing their produce.
    - **Quantity Selector**: Smart +/- controls with quick-select presets.
    - **Related Products**: "More from this farmer" carousel.
- **Cart Management**: Supports multi-farmer carts. Orders are automatically split by farmer during checkout.
- **Checkout**: Integrated with **M-Pesa STK Push**.
- **Order Tracking**: Real-time status timeline with polling for payment and delivery updates.
- **Farmer Ratings**: 1-5 star rating and comments system after delivery.

---

## 🧑‍🌾 Farmer Panel Features (`/farmer/*`)

Designed for ultra-simplicity and low digital literacy.

- **Three-Card Dashboard**: Large tappable cards for **Orders**, **Products**, and **Money**.
- **Bilingual**: Toggle between **English** and **Kiswahili** instantly.
- **Simple Orders**: Card-based tracking (New → Accepted → Delivered). 
- **Auto-Payout**: Marking an order as "Delivered" triggers an automatic **M-Pesa B2C** payout to the farmer (minus 5% fee).
- **Product Manager**: Quick grid with availability toggles. Includes **Voice Recording** support for product descriptions.
- **Security**: PIN-based login (4 digits). If an admin resets a PIN, the farmer is forced to create a new one on login.

---

## 🛡️ Admin Panel Features (`/admin/*`)

The "God Mode" for platform managers.

- **Analytics**: Real-time sales charts (Chart.js) and key performance metrics.
- **Farmer Management**: Approve pending registrations, suspend accounts, and reset PINs.
- **Buyer Management**: Monitor customer activity and manage suspensions.
- **Dispute Resolution**: Resolve flags on orders by refunding buyers or releasing funds to farmers.
- **Payout Retries**: One-click manual retry for any failed M-Pesa B2C transactions.
- **Global Settings**: Configure commission rates, delivery fees, and M-Pesa API modes without touching code.

---

## 🛠️ Technical Implementation

- **Framework**: Laravel 11 (latest)
- **Styling**: Tailwind CSS 3 with "Outfit" font for a premium aesthetic.
- **Interactivity**: Alpine.js for lightweight, reactive components.
- **Database**: SQLite (default) for fast local development.
- **Integrations**:
    - **M-Pesa Daraja API**: STK Push (C2B) and B2C Payouts.
    - **Africa's Talking**: SMS notifications for orders and approvals.

---

## 📂 Database Access

The system uses SQLite. You can browse the database using:
1. **DB Browser for SQLite** (Recommended GUI)
2. **Artisan Tinker**: `php artisan tinker`
3. **SQLite CLI**: `sqlite3 database/database.sqlite`

**Key Tables**:
- `users`: Stores all roles (role column: admin, farmer, buyer).
- `products`: Product catalog with `voice_path` for audio.
- `orders`: Transaction records with `status` and `dispute_flag`.
- `payouts`: Tracks M-Pesa B2C transfers to farmers.
- `settings`: Key-value store for platform configuration.

---

## 📞 Support
For technical issues or API configuration (M-Pesa Keys), refer to the `.env` file documentation within the codebase.
