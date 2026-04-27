# Local Farm Connect - Project Report

## 1. Executive Summary
**Local Farm Connect** is a comprehensive farm-to-table marketplace designed to bridge the gap between small-scale farmers and urban consumers. The platform leverages modern web technologies (Laravel) alongside accessible mobile interfaces (USSD/SMS) to ensure inclusivity for users with varying levels of digital literacy. Key innovations include location-based product discovery, integrated M-Pesa payments for security, and a unified USSD gateway for offline transactions.

---

## 2. Technology Stack
- **Framework**: Laravel 11.x (PHP 8.2+)
- **Database**: SQLite (Development) / Relational Database (Production ready)
- **Frontend**: Blade Templating, Vanilla CSS (Tailwind integrated), Vite
- **Integrations**:
    - **Payments**: Safaricom M-Pesa API (STK Push for collections, B2C for farmer payouts)
    - **Communication**: Africa's Talking API (SMS Notifications & USSD Gateway)
- **Environment**: Ngrok (for local webhook testing)

---

## 3. System Architecture
The system follows the **Model-View-Controller (MVC)** pattern, with additional service layers for external integrations:
- **Controllers**: Handle logic for Admin, Farmer, Buyer, and USSD interactions.
- **Models**: Represent core entities (User, Farm, Product, Order, Payment, Payout, UssdSession).
- **Services**: Abstract complex logic for M-Pesa and SMS to keep controllers lean.
- **Middleware**: Enforce role-based access control (RBAC) and account status (Approval/Active).

---

## 4. Core Features

### A. Buyer Experience
- **Location-Based Discovery**: Products are filtered based on the buyer's proximity to the farm using Haversine formula calculations.
- **Smart Shopping Cart**: Supports adding items from multiple farmers with split-order logic.
- **Seamless Checkout**: Integrated M-Pesa STK Push allows for immediate, secure payments.
- **Order Tracking**: Real-time status updates from "Paid" to "Delivered".
- **Ratings & Reviews**: Feedback loop to build trust in the marketplace.

### B. Farmer Management
- **Farm Profile**: Farmers set up their farm location, delivery radius, and description.
- **Inventory Management**: Easy product listing with support for custom categories and stock images.
- **Order Fulfillment**: Mobile-responsive dashboard to accept, reject, or mark orders as delivered.
- **Automated Payouts**: Upon delivery, the system automatically calculates commissions and initiates an M-Pesa B2C payout to the farmer.

### C. Administrative Control
- **Quality Assurance**: Admin reviews and approves farmer registrations.
- **Revenue Dashboard**: Tracks total sales, commissions, and platform growth.
- **Dispute Resolution**: Tools to handle order cancellations or payment issues.
- **System Configuration**: Global control over delivery fees and commission rates.

---

## 5. USSD & SMS Gateway
A standout feature is the **Unified USSD Interface (*384#)**:
- **Offline Access**: Users can register, browse products, place orders, and manage sales without an internet connection.
- **Stateful Sessions**: The `UssdSession` model tracks user progress through complex multi-step menus.
- **SMS Notifications**: 
    - Buyers receive payment confirmations.
    - Farmers receive "New Order" alerts.
    - Admins receive "System Failure" or "New Registration" alerts.

---

## 6. Payment Integration (M-Pesa)
The system implements a robust payment flow:
1. **Initiation**: STK Push request sent to user's phone.
2. **Verification**: Webhook (`stkCallback`) listens for Safaricom's response.
3. **Ledger**: Payments are logged with unique M-Pesa receipt numbers.
4. **Payout**: Commission is deducted, and the remainder is sent to the farmer's registered phone number via B2C API.

> [!NOTE]
> **Sandbox Payment Simulation**: Because the Safaricom M-Pesa Sandbox does not send real-time callbacks for STK Push (as it cannot simulate user PIN entry), the system includes a realistic 30-second simulation. After initiation, the frontend waits for 30 seconds before calling a secure internal endpoint to mark the order as `paid`. This ensures a seamless demonstration of the end-to-end flow. In production, this is replaced by the actual webhook listener.

---

## 7. Database Schema
Major tables include:
- `users`: Stores profiles with roles (`admin`, `farmer`, `buyer`).
- `farms`: Geo-location and metadata for farming units.
- `products`: Catalog items with pricing, units, and categories.
- `orders` & `order_items`: Transactional data and line items.
- `payments` & `payouts`: Financial tracking of M-Pesa interactions.
- `ussd_sessions`: Temporary state storage for USSD interactions.
- `sms_logs`: Audit trail for all outgoing communications.

---

## 8. Setup & Installation
1. **Clone & Install**:
   ```bash
   composer install
   npm install
   ```
2. **Environment**: Configure `.env` with M-Pesa and Africa's Talking credentials.
3. **Migrations**:
   ```bash
   php artisan migrate --seed
   ```
4. **Webhook Tunneling**:
   ```bash
   ngrok http 8000
   ```

---

## 9. Future Enhancements
- **Voice Integration**: Utilizing the `voice_path` in the product model for audio descriptions in local languages.
- **AI-Driven Logistics**: Optimizing delivery routes based on grouped farm locations.
- **Financial Reporting**: Exportable CSV/PDF reports for farmers' accounting.
