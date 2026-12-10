# APX — How to use the site (step by step)

This guide is for staff who run the APX website from the admin panel. It follows the left-hand menu in the order you will use it.

Local address: `http://localhost/apx`  
Admin address: `http://localhost/apx/admin`

On the live site, replace `http://localhost/apx` with your domain (for example `https://apx.lk`).

## Who can do what

| Role | What they see |
| --- | --- |
| Admin (full access) | Every menu item |
| Staff | Everything except **Users** and **Settings** |
| Driver | **Dashboard**, **Vehicle Bookings**, and **Logout** only |

---

## 1. Sign in

1. Open `http://localhost/apx/admin`.
2. Enter the admin **Email** and **Password**.
3. Click **Sign in**.
4. You land on the **Dashboard**.

If you forget the password:

1. On the login page, open **Forgot password**.
2. Enter the admin email and click **Send reset link**.
3. Open the link from the email.
4. Enter a **New password**, confirm it, and click **Update password**.
5. Sign in with the new password.

To leave the panel, click **Logout** at the bottom of the sidebar.

---

## 2. Read the dashboard

1. Click **Dashboard**.
2. Use the summary cards to see recent bookings, enquiries, and other totals.
3. Open a card or a sidebar item when you need to act on one of those records.
4. Click **Public Homepage** to open the customer website in a new tab and check what visitors see.

---

## 3. Website management

These screens change what visitors see on the public site. After you save, open **Public Homepage** (or the matching public page) and confirm the change.

### 3.1 Manage Pages

1. Click **Manage Pages**.
2. To add a page, fill in the title, slug, content, and SEO fields, then save.
3. To change a page, open its edit action, update the fields, and save.
4. To remove a page, use its delete action and confirm.

The public site uses these pages for content such as About.

### 3.2 Home Banners

1. Click **Home Banners**.
2. Add a banner: title, subtitle, image, button text, and button link.
3. Set the order and leave it active if it should show on the homepage.
4. Save. Edit or delete a banner from the same list when the campaign ends.

### 3.3 Footer Gallery

1. Click **Footer Gallery**.
2. Add an image with a caption or link.
3. Save. The image appears in the site footer.
4. Edit or delete items from the list when they are no longer needed.

### 3.4 Menu Management

1. Click **Menu Management**.
2. Add a menu item: label, link, and whether it is a normal link or a button (such as Apply Now).
3. Save.
4. Drag or use the reorder action so the menu matches the order you want.
5. Edit or delete an item from the same screen.

Check the public header after you save. A bad link here breaks navigation for every visitor.

### 3.5 Services

1. Click **Services**.
2. Add a service: name, short text, icon (emoji or a Bootstrap icon such as `bi-airplane`), and an optional card image.
3. Save. The service card appears on the homepage.
4. To replace an image, edit the service and upload a new file. Use **Remove current image** only when the card should have no photo.

Images: JPEG, PNG, WebP, or GIF. Keep each file under 3 MB.

### 3.6 Blog / News

1. Click **Blog / News**.
2. Click the action to create a post.
3. Enter the title, slug, summary, body, and cover image.
4. Set it to published when it should appear on `/blog`.
5. Save.
6. To change a post later, open it from the list, edit, and save.
7. To remove it, use delete and confirm.

Visitors read posts at `http://localhost/apx/blog` and `http://localhost/apx/blog/{slug}`.

---

## 4. Travel services (what customers can book)

Each of these screens works the same way: open the menu item, add a record, save, then edit or delete from the list. Only **active** records should appear as bookable offers on the public pages.

### 4.1 Flight Tickets — `/admin/flights`

Public page: `/flights`

1. Click **Flight Tickets**.
2. Add the airline, route, price, and other flight details.
3. Set the flight to **active** (or **deal** when it is a special offer).
4. Save.
5. Use the status filter (**all**, **active**, **inactive**, **deal**) to find a flight later.
6. Edit or delete from the row actions.

### 4.2 Hotels — `/admin/hotels`

Public page: `/hotels`

1. Click **Hotels**.
2. Add the hotel name, location, price, description, and photo.
3. Mark it featured or active when it should show on the hotels page.
4. Save.
5. To change the photo, edit the hotel and upload a new image.

### 4.3 Visa Services — `/admin/visa`

Public page: `/visas`

1. Click **Visa Services**.
2. Add the visa type, country or description, price, and requirements.
3. Save and keep it active if customers should apply for it.

### 4.4 Finance Services — `/admin/finance`

1. Click **Finance Services**.
2. Add the finance product name, details, and price or terms.
3. Save. Edit or delete from the list.

### 4.5 Insurance Plans — `/admin/insurance`

Public page: `/insurance`

1. Click **Insurance Plans**.
2. Add the plan name, cover details, and price.
3. Save and keep it active so it shows on the insurance page.

---

## 5. Vehicle management

Do these in order the first time: vehicles, drivers, pricing, then availability. Bookings only work when a vehicle, a price, and an open date exist.

### 5.1 Vehicles — `/admin/vehicles`

1. Click **Vehicles**.
2. Add the vehicle name, type, seats, and other details.
3. Save.
4. Edit or delete from the list. Do not delete a vehicle that still has upcoming bookings.

### 5.2 Drivers — `/admin/drivers`

1. Click **Drivers**.
2. Add the driver name, phone, photo, and other details.
3. Set status to **available**, **busy**, or **offline**.
4. Save.
5. Filter the list by status when you need a free driver.

### 5.3 Vehicle Pricing — `/admin/vehicle-pricing`

1. Click **Vehicle Pricing**.
2. Add a price row for a vehicle and route or trip type.
3. Enter the amount and save.
4. Edit the row when fares change. The public quote uses these prices.

### 5.4 Vehicle Availability — `/admin/vehicle-availability`

1. Click **Vehicle Availability**.
2. Block a vehicle for dates it cannot be hired (workshop, private use, already promised).
3. Save.
4. Delete the block when the vehicle is free again.

### 5.5 Vehicle Bookings — `/admin/vehicle-bookings`

1. Click **Vehicle Bookings**.
2. Review the list and status counts.
3. Open a booking to assign a vehicle and driver (**Assign**).
4. Update the status as the trip moves forward.
5. Create a booking here only when the customer called or walked in. Online customers book from `/vehicle-booking`.

### 5.6 Vehicle Maintenance — `/admin/vehicle-maintenance`

1. Click **Vehicle Maintenance**.
2. Add a record: vehicle, date, and what was done.
3. Save.
4. Delete a record only if it was entered by mistake.

### 5.7 Vehicle Analytics — `/admin/vehicle-analytics`

1. Click **Vehicle Analytics**.
2. Read the charts and status counts. This screen is for review only; change bookings and prices on their own screens.

---

## 6. Daily operations

Use this section every day. New customer requests land here.

### 6.1 Service Bookings — `/admin/bookings`

These are visa, flight, hotel, and insurance requests from the public forms.

1. Click **Service Bookings**.
2. Search by name or reference in the search box.
3. Filter by **type** (visa, flight, hotel, insurance) and **status**.
4. Open a row and set the status:
   - **new** — just arrived
   - **in_progress** — you are working on it
   - **confirmed** — the customer is booked
   - **cancelled** — it will not go ahead
5. Save the status. The customer’s confirmation page uses the booking code they already received.

### 6.2 Applications — `/admin/applications`

1. Click **Applications**.
2. Filter by status: **pending**, **approved**, or **rejected**.
3. Open an application and set the correct status.
4. Use **Export** when you need a CSV of the list.
5. Use the WhatsApp action when you need to message selected applicants. WhatsApp must already be set up under **Settings**.

### 6.3 Enquiries — `/admin/enquiries`

Two lists live on this screen:

- **Messages** — contact form and newsletter signups
- **Inquiries** — quote and general inquiry forms

Steps:

1. Click **Enquiries**.
2. Switch the source to **Messages** or **Inquiries**.
3. Search, then filter (**all**, **new**, **read**, **closed** on inquiries).
4. Open the row and reply to the customer by phone or email.
5. Mark it **read** when you have seen it, or **closed** when it is finished.
6. Delete only spam or duplicates.

### 6.4 Quote Management — `/admin/quotes`

1. Click **Quote Management**.
2. Add a route or quote rule: from, to, and the price or rate the quote form should use.
3. Save.
4. Edit or delete when the fare changes.
5. Test it on the public page `/quote`.

### 6.5 Users — `/admin/users`

Admin role only.

1. Click **Users**.
2. Find the account.
3. Turn the account on or off with the active toggle.
4. Change the role when someone should be staff, driver, or full admin.
5. Use **Export** for a CSV of users.

---

## 7. Settings

Admin role only. Click **Settings**.

1. Update the site name, contact details, timezone, and theme options.
2. Click **Save**.
3. Open **WhatsApp** settings when the panel should send WhatsApp messages.
4. Enter the WhatsApp credentials and save.
5. Use **Send** on that screen to send a test message before you use bulk WhatsApp on Applications.

Theme options on this screen control whether the public site can switch light and dark, and whether the header clock is shown.

---

## 8. What the customer does on the public site

Use these steps to test that an admin change is really live.

| Customer goal | Address | What they do |
| --- | --- | --- |
| Browse the homepage | `/` | Read banners, services, and footer |
| Request a visa | `/visas` | Fill the visa form and submit |
| Request a flight | `/flights` | Fill the flight form and submit |
| Request a hotel | `/hotels` | Fill the hotel form and submit |
| Request insurance | `/insurance` | Fill the insurance form and submit |
| Get a travel quote | `/quote` | Choose the route and submit |
| Book a vehicle | `/vehicle-booking` | Get a quote, check dates, submit, then enter the OTP |
| Read news | `/blog` | Open a post; they can also subscribe |
| Send a message | `/contact` | Fill the contact form |
| Apply | Apply form on the site | Submit an application |

After a customer submits:

1. Visa, flight, hotel, and insurance requests appear under **Service Bookings**.
2. Contact messages and quote inquiries appear under **Enquiries**.
3. Job or service applications appear under **Applications**.
4. Vehicle bookings appear under **Vehicle Bookings**. The customer can open the invoice and tracking link from the reference they received.

Vehicle booking path for a customer:

1. Open `/vehicle-booking`.
2. Choose the vehicle and trip details and request a quote.
3. Check that the dates are free.
4. Submit the booking.
5. Enter the OTP to confirm.
6. Keep the reference. Invoice: `/vehicle-booking/invoice/{ref}`. Tracking: `/vehicle-booking/tracking/{ref}`.

---

## 9. A normal working day

1. Sign in.
2. Read the **Dashboard**.
3. Open **Enquiries** and clear anything still **new**.
4. Open **Service Bookings** and move each **new** row to **in_progress** or **confirmed**.
5. Open **Applications** and approve or reject pending rows.
6. Open **Vehicle Bookings**, assign a vehicle and driver, and update the trip status.
7. If fares or offers changed, update **Vehicle Pricing**, **Flight Tickets**, **Hotels**, or **Home Banners**.
8. Open **Public Homepage** and click through the page you changed.
9. Log out when you leave the desk.

---

## 10. If something does not save

1. Stay on the page and read the red message at the top. It names the missing field or the bad status.
2. Fill every required field and submit again. Do not refresh before you submit, or the form token expires and you must reload and enter the data again.
3. For images, use JPEG, PNG, WebP, or GIF under 3 MB.
4. If the whole admin page is blank, reload once. Then open `http://localhost/apx/admin/login` directly.
5. If a list says a table is missing, the database for that module has not been installed. Run the project migrations before adding records.
