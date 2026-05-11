# Umabao wa Matangazo - Mfumo wa Bei ya Mahindi
## Crop Price System - Tanzania

### 🎯 Nini Ilifanywa (What Was Fixed)

Mfumo huu ulikuwa na tatizo ambalo linalofanya dashboard haiwezi kupata tarifa za mahindi. Tatizo la asili lilikuwa:

**The Problem:**
- The dashboard.php file had incomplete price calculator functionality
- The HTML form for calculating crop prices was missing completely
- Users couldn't see or interact with the price calculator feature
- The API (get_prices.php) existed but had no frontend to use it

**What Was Fixed:**
1. ✅ **Added Price Calculator Modal** - Complete form in dashboard.php with:
   - Crop selection dropdown
   - Region/Kanda selection
   - District/Wilaya selection (dynamically populated)
   - Weight input field
   - Calculate button

2. ✅ **Updated JavaScript (main.js)** - Added:
   - Proper event listeners initialization
   - District filtering based on selected region
   - Price calculation and display logic
   - Modal management functions
   - Better error handling in Swahili

3. ✅ **Added Menu Item** - Price calculator accessible from sidebar menu:
   - "Kalkuli Bei" option in sidebar navigation

4. ✅ **Fixed CSS Styling** - Added proper styles for:
   - Form elements (inputs, selects)
   - Modal displays
   - Result containers
   - Button states and animations

5. ✅ **Created Database Setup** - Created setup scripts:
   - `setup_database.php` - Automatically creates all needed tables
   - `setup.php` - User-friendly setup wizard
   - Sample data insertion for crops, locations, and prices

---

### 📋 Muundo wa Mfumo (System Structure)

```
crop_price_system/
├── config/
│   └── database.php          # Database configuration
├── api/
│   └── get_prices.php        # API endpoint for fetching prices
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── main.js           # Price calculator JavaScript
├── dashboard.php             # Main dashboard with price calculator
├── insert_prices.php         # Script to insert sample prices
├── setup.php                 # Setup wizard (NEW)
├── setup_database.php        # Database initialization (NEW)
└── [other files]
```

---

### 🚀 Jinsi ya Kuandaa (How to Set Up)

#### **Option 1: Automatic Setup (Recommended)**

1. Open your browser and go to: `http://localhost/crop_price_system/setup.php`
2. Click "Tengeneza Database" button
3. Wait for confirmation
4. Click "Nenda kwenye Dashboard"

#### **Option 2: Manual Setup**

```bash
# Run these in your terminal or browser:
1. Visit: http://localhost/crop_price_system/setup_database.php
2. This creates all tables and adds sample data
3. Then visit: http://localhost/crop_price_system/insert_prices.php
4. This adds price data for crops in different locations
```

---

### 💾 Database Structure

#### **1. crops table**
```sql
- id (PRIMARY KEY)
- name (VARCHAR) - Jina la mahindi
- description (TEXT)
- created_at (TIMESTAMP)
```

#### **2. locations table**
```sql
- id (PRIMARY KEY)
- region (VARCHAR) - Kanda (e.g., Dar es Salaam, Mbeya)
- district (VARCHAR) - Wilaya (e.g., Kinondoni, Ilala)
- UNIQUE (region, district)
```

#### **3. prices table**
```sql
- id (PRIMARY KEY)
- crop_id (INT FOREIGN KEY)
- location_id (INT FOREIGN KEY)
- price_per_kg (DECIMAL) - Bei kwa kilo
- price_per_bag (DECIMAL) - Bei kwa gunia
- effective_date (DATE)
- created_at, updated_at (TIMESTAMPS)
```

#### **4. users table**
```sql
- id (PRIMARY KEY)
- username, email (UNIQUE)
- password (hashed)
- full_name, phone
- timestamps
```

#### **5. advertisements table**
```sql
- id (PRIMARY KEY)
- user_id (FOREIGN KEY)
- title, description, category
- price, phone, status
- timestamps
```

---

### 🎮 Jinsi ya Kutumia (How to Use)

#### **1. Login**
- Go to `login.php`
- Login with your credentials

#### **2. Access Price Calculator**
- From sidebar menu, click "Kalkuli Bei"
- Or from the dashboard, use the sidebar navigation

#### **3. Calculate Prices**
1. Select a crop (mahindi, mpunga, maharage, etc.)
2. Select region (Dar es Salaam, Mbeya, Arusha, etc.)
3. Select district (automatically updates based on region)
4. Enter weight in kilograms
5. Click "Hesabu Bei" button
6. See results:
   - Bei kwa KG (Price per kilogram)
   - Bei kwa Gunia (Price per 100kg bag)
   - Jumla ya Bei (Total price for your weight)

---

### 🔌 API Endpoints

#### **GET /api/get_prices.php**

Fetches the latest price for a crop in a specific district.

**Parameters:**
- `crop_id` (int) - ID of the crop
- `district` (string) - Name of the district

**Response:**
```json
{
  "success": true,
  "data": {
    "price_per_kg": 800,
    "price_per_bag": 80000,
    "crop_name": "Mahindi",
    "region": "Dar es Salaam",
    "district": "Kinondoni"
  }
}
```

**Example Request:**
```
GET /api/get_prices.php?crop_id=1&district=Kinondoni
```

---

### 📊 Sample Data

**Crops:**
- Mahindi (Corn)
- Mpunga (Rice)
- Maharage (Beans)
- Mchicha (Vegetables)
- Karanga (Groundnuts)

**Regions & Districts:**
- Dar es Salaam: Kinondoni, Ilala, Temeke, Ubungo, Kigamboni
- Mbeya: Mbeya Urban, Mbozi, Kyela, Rungwe
- Arusha: Arusha Urban, Meru, Karatu, Monduli
- Mwanza: Nyamagana, Ilemela, Sengerema
- Morogoro: Morogoro Urban, Kilosa, Mvomero

---

### 🛠️ Troubleshooting

**Problem: "No price data available"**
- Solution: Run `insert_prices.php` to add price data

**Problem: Districts not showing**
- Solution: Make sure locations table is populated. Run `setup_database.php`

**Problem: Form not appearing**
- Solution: Check that JavaScript is enabled in your browser
- Check browser console for errors (F12 > Console)

**Problem: Database connection error**
- Solution: Check `config/database.php` - verify MySQL credentials and database name

---

### 📱 Features Added

✅ Complete price calculator modal with form validation
✅ Dynamic district population based on region selection
✅ Real-time price fetching from API
✅ Formatted number display for prices
✅ Animated result display
✅ Mobile-responsive design
✅ Sidebar menu integration
✅ Database setup wizard
✅ Sample data generation
✅ Swahili language support

---

### 📝 Notes

- Prices should be updated regularly using `insert_prices.php` or admin panel
- The system uses AJAX for price fetching without page reload
- All prices are stored in Tanzania Shillings (TZS)
- The price per bag defaults to 100kg bags if not specified

---

### 👤 Users & Support

For help or issues:
1. Check the database structure
2. Verify all files are present
3. Check browser console for JavaScript errors
4. Ensure MySQL service is running
5. Review the API response in browser Network tab

---

**Version: 2.0.0**  
**Last Updated: 2024**  
**Language: Swahili/English**
