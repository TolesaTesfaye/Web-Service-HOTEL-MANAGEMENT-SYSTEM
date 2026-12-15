# HOTEL MANAGEMENT WEB SERVICE - DEVELOPMENT PLAN

## ⚙️ RECOMMENDED SETTINGS (Applied)

✅ **API Authentication:** No authentication (simple for testing between groups)  
✅ **External Bookings:** Can book without user registration (send customer details)  
✅ **Manager-Hotel:** One manager manages ONE hotel  
✅ **Room Availability:** Overlapping dates = unavailable  
✅ **Cancellation:** Customers can cancel their own bookings  
✅ **Sample Data:** 5 hotels in Ethiopian cities  
✅ **Tourist Website:** Inside project as `tourist-website/`  
✅ **Images:** Placeholder URLs (no upload functionality)  
✅ **Integration:** Your API PROVIDES data only (doesn't consume others yet)  
✅ **Approach:** Simple but complete working system  
✅ **Priority:** REST API + Integration first

---

## 📅 DEVELOPMENT PHASES

We will build this project in **10 clear phases**. Each phase is a complete, testable unit.

---

## 🔷 PHASE 1: FOUNDATION & DATABASE SETUP
**Goal:** Set up project structure and database

### What We'll Do:
1. Create complete folder structure
2. Create MySQL database and all tables
3. Insert sample data (5 hotels, room types, amenities, test users)
4. Create configuration files (database.php, constants.php)
5. Test database connection

### Files Created:
- `/config/database.php`
- `/config/constants.php`
- `/database/schema.sql`
- `/database/sample_data.sql`
- `/test-connection.php` (temporary test file)

### How to Test:
- Run schema.sql in phpMyAdmin
- Open `http://localhost/HotelManagementSystem/test-connection.php`
- Should see "✅ Database Connected Successfully"

### Time: 1 session (~30-45 minutes with explanations)

---

## 🔷 PHASE 2: CORE PHP CLASSES (Business Logic)
**Goal:** Build reusable PHP classes for all operations

### What We'll Do:
1. Create Database connection class
2. Create User class (register, login, authenticate)
3. Create Hotel class (getAll, getById, create, update, delete)
4. Create Room class (getAll, getByHotel, checkAvailability)
5. Create Booking class (create, validate, getById, cancel)
6. Create ApiResponse class (standardized JSON responses)

### Files Created:
- `/classes/Database.php`
- `/classes/User.php`
- `/classes/Hotel.php`
- `/classes/Room.php`
- `/classes/Booking.php`
- `/classes/ApiResponse.php`
- `/test-classes.php` (test each class)

### How to Test:
- Run `test-classes.php` to verify each class works
- Test User registration
- Test Hotel retrieval
- Test Room availability check

### Time: 1-2 sessions (~1-2 hours)

---

## 🔷 PHASE 3: REST API ENDPOINTS ⭐ (CRITICAL)
**Goal:** Build functional REST API for external systems

### What We'll Do:
1. Create Hotels API (`/api/hotels.php`)
   - GET all hotels
   - GET hotel by ID
   - GET hotels by city
2. Create Rooms API (`/api/rooms.php`)
   - GET rooms by hotel
3. Create Availability API (`/api/availability.php`)
   - Check room availability for dates
4. Create Bookings API (`/api/bookings.php`)
   - POST create booking
   - GET booking details
   - DELETE cancel booking
5. Add CORS headers for cross-origin requests

### Files Created:
- `/api/hotels.php`
- `/api/rooms.php`
- `/api/availability.php`
- `/api/bookings.php`
- `/config/cors.php`

### How to Test:
- Open browser: `http://localhost/HotelManagementSystem/api/hotels.php`
- Should see JSON response with hotels
- Test all endpoints with different parameters

### Time: 1-2 sessions (~1-2 hours)

---

## 🔷 PHASE 4: API TESTING PAGE ⭐ (CRITICAL)
**Goal:** Create a testing interface for the API

### What We'll Do:
1. Create HTML page with forms to test all API endpoints
2. Add JavaScript to send requests and display responses
3. Test scenarios:
   - Search hotels
   - Check availability
   - Create booking
   - View booking
   - Cancel booking

### Files Created:
- `/testing/api-tester.html`
- `/testing/css/tester.css`
- `/testing/js/api-test.js`

### How to Test:
- Open `http://localhost/HotelManagementSystem/testing/api-tester.html`
- Test each API endpoint
- Verify JSON responses

### Time: 1 session (~45 minutes)

---

## 🔷 PHASE 5: AUTHENTICATION SYSTEM
**Goal:** User registration, login, logout, session management

### What We'll Do:
1. Create registration page (HTML form + PHP handler)
2. Create login page (HTML form + PHP handler)
3. Create logout handler
4. Implement session management
5. Create session checker for protected pages
6. Add role-based authorization function

### Files Created:
- `/auth/register.php`
- `/auth/login.php`
- `/auth/logout.php`
- `/auth/session-check.php`
- `/includes/functions.php` (helper functions)

### How to Test:
- Register a new user
- Login with credentials
- Verify session is created
- Logout and verify session destroyed

### Time: 1 session (~1 hour)

---

## 🔷 PHASE 6: ADMIN PANEL
**Goal:** Complete admin dashboard and management tools

### What We'll Do:
1. Create admin dashboard (statistics, overview)
2. Create user management page (view, create, edit, delete users)
3. Create hotel management page (view, create, edit, delete hotels)
4. Create bookings view (see all bookings)
5. Create reports page (basic statistics)
6. Add admin navigation (header, sidebar, footer)

### Files Created:
- `/admin/index.php` (dashboard)
- `/admin/manage-users.php`
- `/admin/manage-hotels.php`
- `/admin/view-bookings.php`
- `/admin/reports.php`
- `/admin/includes/header.php`
- `/admin/includes/sidebar.php`
- `/admin/includes/footer.php`
- `/assets/css/admin.css`

### How to Test:
- Login as admin
- Create/edit/delete users
- Create/edit/delete hotels
- View all bookings
- Check statistics

### Time: 2 sessions (~2 hours)

---

## 🔷 PHASE 7: MANAGER PANEL
**Goal:** Manager dashboard for hotel management

### What We'll Do:
1. Create manager dashboard (hotel overview)
2. Create hotel details page (view assigned hotel)
3. Create room management page (add, edit, delete rooms)
4. Create availability management (set room status)
5. Create bookings view (see hotel bookings)
6. Add manager navigation

### Files Created:
- `/manager/index.php` (dashboard)
- `/manager/my-hotel.php`
- `/manager/manage-rooms.php`
- `/manager/view-bookings.php`
- `/manager/availability.php`
- `/manager/includes/header.php`
- `/manager/includes/sidebar.php`
- `/manager/includes/footer.php`
- `/assets/css/manager.css`

### How to Test:
- Login as manager
- View assigned hotel
- Add/edit/delete rooms
- Change room availability
- View hotel bookings

### Time: 2 sessions (~2 hours)

---

## 🔷 PHASE 8: CUSTOMER PANEL
**Goal:** Customer interface for booking rooms

### What We'll Do:
1. Create customer dashboard (welcome, quick stats)
2. Create hotel search page (search by city, dates)
3. Create hotel details page (view rooms, amenities)
4. Create booking page (book a room)
5. Create my bookings page (view booking history)
6. Create profile page (edit user info)
7. Add customer navigation

### Files Created:
- `/customer/index.php` (dashboard)
- `/customer/search-hotels.php`
- `/customer/hotel-details.php`
- `/customer/book-room.php`
- `/customer/my-bookings.php`
- `/customer/profile.php`
- `/customer/includes/header.php`
- `/customer/includes/navbar.php`
- `/customer/includes/footer.php`
- `/assets/css/customer.css`

### How to Test:
- Login as customer
- Search for hotels
- View hotel details
- Book a room
- View booking history
- Cancel a booking

### Time: 2 sessions (~2 hours)

---

## 🔷 PHASE 9: TOURIST TESTING WEBSITE ⭐ (CRITICAL)
**Goal:** Separate website demonstrating service integration

### What We'll Do:
1. Create tourist homepage (introduce all 4 services)
2. Create hotel search page (uses YOUR API)
3. Create hotel details page (displays rooms from API)
4. Create booking page (creates booking via API)
5. Create my reservations page (view bookings via API)
6. Add placeholders for other 3 services (Tour, Restaurant, Taxi)
7. Style with clean, tourist-friendly design

### Files Created:
- `/tourist-website/index.html`
- `/tourist-website/search-hotels.html`
- `/tourist-website/hotel-details.html`
- `/tourist-website/book-hotel.html`
- `/tourist-website/my-reservations.html`
- `/tourist-website/css/tourist.css`
- `/tourist-website/js/hotel-api-client.js`
- `/tourist-website/js/app.js`

### How to Test:
- Open `http://localhost/HotelManagementSystem/tourist-website/`
- Search for hotels (calls your API)
- View hotel details
- Make a booking (creates booking in your database)
- View reservations

### Time: 2 sessions (~2 hours)

---

## 🔷 PHASE 10: POLISH, TESTING & DOCUMENTATION
**Goal:** Final testing, bug fixes, and documentation

### What We'll Do:
1. Test all API endpoints thoroughly
2. Test all user roles (Admin, Manager, Customer)
3. Test tourist website integration
4. Fix any bugs found
5. Add CSS styling improvements
6. Write integration guide for other groups
7. Write API documentation
8. Create deployment guide
9. Prepare demo/presentation

### Files Created:
- `/docs/INTEGRATION_GUIDE.md` (for other groups)
- `/docs/API_EXAMPLES.md` (code examples)
- `/docs/DEPLOYMENT_GUIDE.md`
- `/docs/USER_MANUAL.md`
- `/README.md` (project overview)

### How to Test:
- Complete booking flow end-to-end
- Test API from external tool (Postman/browser)
- Verify data consistency
- Test error handling

### Time: 1-2 sessions (~1-2 hours)

---

## 📊 TIMELINE SUMMARY

| Phase | Focus | Time Estimate | Priority |
|-------|-------|---------------|----------|
| Phase 1 | Database Setup | 45 min | Critical |
| Phase 2 | PHP Classes | 1-2 hours | Critical |
| Phase 3 | REST API | 1-2 hours | Critical ⭐ |
| Phase 4 | API Testing | 45 min | Critical ⭐ |
| Phase 5 | Authentication | 1 hour | High |
| Phase 6 | Admin Panel | 2 hours | High |
| Phase 7 | Manager Panel | 2 hours | Medium |
| Phase 8 | Customer Panel | 2 hours | Medium |
| Phase 9 | Tourist Website | 2 hours | Critical ⭐ |
| Phase 10 | Testing & Docs | 1-2 hours | High |

**Total Estimated Time:** 14-18 hours of development

**Working Schedule:** If you work 2-3 hours per day, you can complete in 1-2 weeks.

---

## 🎯 PRIORITY FOCUS

For your project evaluation, focus most on:

### Must-Have (Critical):
1. ✅ Working REST API (Phase 3)
2. ✅ API returns real data from MySQL
3. ✅ Tourist website can call your API (Phase 9)
4. ✅ Booking flow works end-to-end
5. ✅ Database properly structured (Phase 1)

### Should-Have (High):
6. ✅ User authentication works (Phase 5)
7. ✅ Admin can manage system (Phase 6)
8. ✅ Documentation for other groups (Phase 10)

### Nice-to-Have (Medium):
9. Manager panel works (Phase 7)
10. Customer panel works (Phase 8)
11. Clean UI/CSS styling

---

## 🚀 GETTING STARTED - NEXT STEPS

### Right Now:
1. **Confirm XAMPP is running**
   - Start XAMPP Control Panel
   - Start Apache and MySQL

2. **Verify Access:**
   - Open browser: `http://localhost/`
   - Open phpMyAdmin: `http://localhost/phpmyadmin/`

3. **Ready to Begin Phase 1**

---

## 📝 HOW WE'LL WORK

For each phase, I will:

1. ✅ Explain what we're building
2. ✅ Show the complete code
3. ✅ Tell you exactly where to save each file
4. ✅ Explain important code sections
5. ✅ Show you how to test it
6. ✅ Take screenshots/examples where helpful
7. ✅ Wait for your confirmation before moving to next phase

---

## ❓ QUICK REFERENCE

**Your Project URL:**  
`http://localhost/HotelManagementSystem/`

**API Base URL:**  
`http://localhost/HotelManagementSystem/api/`

**Database Name:**  
`hotel_management_system`

**Default Admin Login:**  
Username: `admin`  
Password: `admin123`

---

## ✅ CONFIRMATION

Before we start Phase 1, please confirm:

- [ ] XAMPP is installed and running
- [ ] You can access `http://localhost/`
- [ ] You can access `http://localhost/phpmyadmin/`
- [ ] Project folder exists: `c:\xampp\htdocs\HotelManagementSystem\`
- [ ] You're ready to begin Phase 1

**Type "START PHASE 1" when ready, and we'll begin building!**

---

**Current Status:** ⏸️ Awaiting confirmation to start  
**Next Phase:** Phase 1 - Foundation & Database Setup
