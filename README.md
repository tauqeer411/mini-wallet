# Digital Wallet Application

A full-stack digital wallet application built with Laravel 12 and Vue.js 3 (Composition API), featuring real-time transaction updates via Pusher.

## Features

- **Money Transfers**: Send money to other users with automatic commission calculation (1.5%)
- **Transaction History**: View all incoming and outgoing transactions
- **Real-time Updates**: Instant balance and transaction updates via Pusher
- **High Concurrency Support**: Database row-level locking prevents race conditions
- **Scalable Balance Management**: Balance stored in users table (not calculated from transactions)
- **Atomic Transactions**: All transfers are fully atomic with rollback on failure
- **Comprehensive Validation**: Server-side validation for all transfers

## Technology Stack

- **Backend**: Laravel 12
- **Frontend**: Vue.js 3 (Composition API)
- **Database**: MySQL/PostgreSQL
- **Real-time**: Pusher
- **Authentication**: Laravel Sanctum

## Installation

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+
- MySQL/PostgreSQL
- Pusher account (for real-time features)

### Backend Setup

1. Clone the repository and install dependencies:
```bash
composer install
npm install
```

2. Copy the environment file:
```bash
cp .env.example .env
```

3. Generate application key:
```bash
php artisan key:generate
```

4. Configure your `.env` file:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wallet_db
DB_USERNAME=your_username
DB_PASSWORD=your_password

BROADCAST_CONNECTION=pusher

PUSHER_APP_ID=your_pusher_app_id
PUSHER_APP_KEY=your_pusher_app_key
PUSHER_APP_SECRET=your_pusher_secret
PUSHER_APP_CLUSTER=mt1

VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_HOST="${PUSHER_HOST}"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
```

5. Run migrations:
```bash
php artisan migrate
```

6. Seed the database with test users:
```bash
php artisan db:seed --class=UserSeeder
```

This will create 5 test users with initial balances:
- **John Doe** - `john@example.com` - Balance: $1,000.00
- **Jane Smith** - `jane@example.com` - Balance: $2,500.50
- **Bob Johnson** - `bob@example.com` - Balance: $500.75
- **Alice Williams** - `alice@example.com` - Balance: $3,000.00
- **Charlie Brown** - `charlie@example.com` - Balance: $750.25

**All users have the password: `password`**

7. Publish Sanctum configuration (if needed):
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

### Frontend Setup

1. Build assets:
```bash
npm run build
```

Or for development:
```bash
npm run dev
```

## API Endpoints

### Authentication Endpoints

#### POST /api/register

Register a new user account.

**Request Body:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password",
    "password_confirmation": "password"
}
```

**Response:**
```json
{
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "token": "1|xxxxxxxxxxxxx"
}
```

#### POST /api/login

Login with existing credentials.

**Request Body:**
```json
{
    "email": "john@example.com",
    "password": "password"
}
```

**Response:**
```json
{
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "token": "1|xxxxxxxxxxxxx"
}
```

#### POST /api/logout

Logout and revoke the current authentication token.

**Headers:**
```
Authorization: Bearer {token}
```

**Response:** `204 No Content`

#### GET /api/user

Get the currently authenticated user.

**Headers:**
```
Authorization: Bearer {token}
```

**Response:**
```json
{
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "balance": "1000.00"
}
```

### Transaction Endpoints

All transaction endpoints require authentication via Laravel Sanctum.

### GET /api/transactions

Returns transaction history and current balance for the authenticated user.

**Response:**
```json
{
    "balance": 1000.50,
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "transactions": {
        "data": [...],
        "current_page": 1,
        "last_page": 1
    }
}
```

### POST /api/transactions

Creates a new money transfer.

**Request Body:**
```json
{
    "receiver_id": 2,
    "amount": 100.00
}
```

**Response:**
```json
{
    "message": "Transfer completed successfully",
    "transaction": {
        "id": 1,
        "sender_id": 1,
        "receiver_id": 2,
        "amount": "100.00",
        "commission_fee": "1.50",
        "created_at": "2024-01-01T12:00:00.000000Z"
    },
    "new_balance": 898.50
}
```

## Key Implementation Details

### High Concurrency Handling

The transfer endpoint uses database row-level locking (`lockForUpdate()`) to prevent race conditions when multiple transfers occur simultaneously:

```php
$sender = User::where('id', $sender->id)
    ->lockForUpdate()
    ->firstOrFail();
```

### Scalable Balance Management

Balances are stored directly in the `users` table and updated atomically during transfers. This approach scales to millions of transactions without performance degradation.

### Commission Calculation

A 1.5% commission is automatically calculated and deducted from the sender:
- Transfer amount: $100.00
- Commission (1.5%): $1.50
- Total debited from sender: $101.50
- Credited to receiver: $100.00

### Real-time Updates

Transactions are broadcast via Pusher to both sender and receiver using private channels:
- Channel: `private-user.{user_id}`
- Event: `transaction.created`

## Development

### Running the Application

1. Start Laravel development server:
```bash
php artisan serve
```

2. Start Vite dev server (in another terminal):
```bash
npm run dev
```

3. Visit `http://localhost:8000`

### Testing the Application

1. **Login**: Use any of the seeded users:
   - Email: `john@example.com` (or any other seeded user)
   - Password: `password`

2. **Transfer Money**: 
   - Enter a recipient's user ID (1-5 for seeded users)
   - Enter an amount
   - Click "Send Money"

3. **View Transactions**: 
   - All transactions (sent and received) appear in real-time
   - Balance updates automatically via Pusher

### Database Seeding

To reset and reseed the database:
```bash
php artisan migrate:fresh --seed
```

Or seed only users:
```bash
php artisan db:seed --class=UserSeeder
```

### Testing

Run the test suite:
```bash
php artisan test
```

## Security Considerations

- All API endpoints are protected by Laravel Sanctum authentication
- Input validation on all user inputs
- SQL injection protection via Eloquent ORM
- CSRF protection for web routes
- Private channels for real-time updates (user-specific)

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
