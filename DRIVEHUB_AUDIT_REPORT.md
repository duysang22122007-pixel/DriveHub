# DriveHub - Bao cao kiem tra va nang cap

Ngay: 2026-12-22

## A. Tong quan cau truc

- Kien truc: PHP MVC, namespace `App\`, autoload trong `public/index.php`.
- Router: `routes/web.php`, middleware xac thuc/phan quyen/CSRF.
- Controller: `app/Controllers/`.
- Model va truy van PDO: `app/Models/`.
- View: `app/Views/`.
- Cau hinh: `config/`.
- CSS/JS cong khai: `public/assets/`.
- SQL va migration: `database/`.
- MySQL live da kiem tra: `autocare_hub`, MySQL 8.0.30.

## B. Loi phat hien va cach sua

| File | Vi tri | Nguyen nhan | Cach sua |
|---|---|---|---|
| `app/Models/Appointment.php` | `requestCancellationByCustomer()` | Cho phep huy truc tiep hoac gui yeu cau huy khi thieu ly do | Bat buoc ly do 1-500 ky tu o tang model cho ca hai che do huy |
| `app/Views/customer/appointments/show.php` | Form huy lich | HTML khong bat buoc ly do | Them `required` vao textarea ly do |
| `app/Models/Invoice.php` | `recordPayment()` | Co the tao giao dich pending moi trong khi hoa don da co giao dich pending | Kiem tra giao dich pending trong transaction; giu nguyen co che idempotency cua luong thanh toan hien co |
| `app/Models/ContactMessage.php` | Quan ly lien he | Chua co truy van va cap nhat trang thai cho noi dung lien he | Them danh sach, loc, phan trang va cap nhat trang thai |
| `app/Controllers/AdminController.php` | Admin | Chua co controller cho noi dung lien he | Them danh sach va cap nhat trang thai lien he |
| `routes/web.php` | Route admin | Chua co route quan ly lien he | Them GET/POST `/admin/contacts` |
| `app/Views/admin/contacts/index.php` | View moi | Chua co giao dien quan ly lien he | Them bang lien he, loc va cap nhat trang thai |
| `app/Views/admin/_layout.php` | Sidebar | Chua co muc lien he | Them menu "Nội dung liên hệ" |
| `app/Views/admin/faq/index.php` | Nut sua FAQ | JSON duoc noi truc tiep vao thuoc tinh `onclick`, lam hong HTML attribute voi dau nhay va tao nguy co attribute XSS | Chuyen du lieu sang `data-*` duoc escape HTML va gan click handler bang JavaScript |
| `routes/web.php` | Route `/` | Trang chu cong khai bi middleware dang nhap bao ve, khach moi bi day vao luong dashboard | Tro route goc toi homepage cong khai; cac route customer/admin van giu middleware |
| `app/Views/partials/customer-header.php`, `app/Views/auth/login.php`, `app/Views/auth/register.php` | Link logo va dieu huong guest | Link trang chu cua khach vang lai dan toi trang dich vu thay vi homepage | Chuyen logo va lien ket section guest ve homepage |

## C. File da chinh sua

- `app/Models/Appointment.php`
- `app/Models/Invoice.php`
- `app/Models/ContactMessage.php`
- `app/Controllers/AdminController.php`
- `app/Views/customer/appointments/show.php`
- `app/Views/admin/_layout.php`
- `app/Views/admin/contacts/index.php`
- `routes/web.php`
- `app/Views/admin/faq/index.php`
- `app/Views/partials/customer-header.php`
- `app/Views/auth/login.php`
- `app/Views/auth/register.php`
- `public/index.php`
- `public/assets/auth.js`
- `public/assets/form-drafts.js`
- `README.md`

## D. Chuc nang da nang cap

- Huy lich bat buoc ly do o backend va frontend.
- Chan tao giao dich thanh toan pending moi khi hoa don da co giao dich dang chờ; giu lai idempotency/replay guard cua luong thanh toan hien tai.
- Bo sung quan ly noi dung lien he cho Admin.
- Bo sung menu, loc, bang va cap nhat trang thai lien he.
- Them gioi han 5 lan dang nhap sai trong 15 phut theo email de giam rui ro brute-force.
- Them security headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- Them loading state va chan submit kep cho form qua JavaScript dung chung.
- Dat URL ung dung tu dong theo script location neu `.env` khong khai bao `APP_URL`, tranh loi tai nguyen khi chay bang PHP built-in server hoac Laragon.
- Mo homepage marketing cho khach vang lai tai `/`, giu nguyen bao ve dang nhap/phan quyen cho dashboard va cac tinh nang theo role; cap nhat dieu huong logo va README.
- Sua nut sua FAQ de noi dung co dau nhay/markup duoc nap chinh xac va khong bi dien truc tiep vao JavaScript inline.
- Khi dua thay doi len `main` moi nhat, giu nguyen luong thanh toan Demo/idempotency da co tren `main`; khong ghi de cac tinh nang da merge sau PR #71.

## E. Thay doi database

- Khong tao migration moi vi database hien tai da co cac bang va rang buoc lien quan.
- Da xac nhan du lieu va index cho cac bang module:
  - `users`, `vehicles`, `vehicle_brands`, `vehicle_models`
  - `services`, `service_categories`
  - `appointments`, `appointment_details`
  - `maintenance_tickets`, `maintenance_details`, `maintenance_histories`
  - `invoices`, `invoice_details`, `payments`, `reviews`, `notifications`
- Da xac nhan unique ticket cho moi appointment, unique ticket cho moi invoice, unique review theo ticket va unique slot lich hen.
- Khong thay doi/xoa bang, cot hay du lieu live.

## F. Ket qua kiem thu

| Bai kiem tra | Ket qua |
|---|---|
| PHP lint toan bo `*.php` | PASS |
| PHP lint lai sau cap nhat homepage/FAQ | PASS - 112 files |
| PHP diagnostics cho `app/Views/admin/faq/index.php` | PASS - khong co diagnostics |
| Render FAQ voi dau nhay, the HTML va chuoi thuoc tinh doc hai | PASS - du lieu duoc encode trong `data-*`, khong con inline `onclick` |
| JavaScript syntax `auth.js`, `form-drafts.js` | PASS |
| Ket noi MySQL live `autocare_hub` | PASS |
| Hien thi danh sach 27 bang live | PASS |
| GET `/login` | PASS |
| POST `/login` khong co CSRF | PASS - 419 |
| PUT `/login` | PASS - 405 voi Allow GET, POST |
| GET `/contact` | PASS - 200 |
| GET `/admin` khi chua dang nhap | PASS - redirect login |
| Guard ly do hủy lich o model | PASS |
| Load danh sach noi dung lien he qua Model | PASS |
| Trang dang nhap bang Playwright browser | PASS - trang va form hien thi dung |
| Dang nhap sai bang browser | PASS - hien thong bao loi va HTTP 422 |
| Security headers tren HTTP response | PASS |
| GET `/` homepage cong khai | PASS - HTTP 200 |
| GET `/login`, `/services` | PASS - HTTP 200 |
| Responsive visual bang screenshot desktop | PASS - trang dang nhap co layout desktop ro rang |
| JavaScript console | PASS - khong co loi tai nguyen sau khi dat APP_URL tu dong |
| Full login/CRUD bang tai khoan that | NOT TESTED - khong su dung tai khoan that de thay doi du lieu |

## G. Loi con ton tai

- Luong thanh toan Demo hien co tren `main` khong xu ly giao dich ngan hang that; can tich hop va kiem chung voi payment gateway truoc production.
- `APP_ENV=local` co luong reset password redirect truc tiep vi muc dich phat trien; phai doi sang production va cau hinh mail transport truoc khi deploy.
- Chua co tai khoan demo duoc tao rieng de automation browser toan bo CRUD.
- Mot so giao dien van dung CSS in-line; nen tach CSS chung neu tiep tuc chuong trinh UI system.

## H. Huong dan chay tren Laragon

1. Khoi dong MySQL va Apache trong Laragon.
2. Dat document root `D:\laragon\www\DriveHub\public`.
3. Dam bao `.env` co:
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_NAME=autocare_hub`
   - `DB_USERNAME=root`
   - `DB_PASSWORD=`
   - `APP_URL=http://localhost/DriveHub`
4. Truy cap `http://localhost/DriveHub/public/` hoac URL Laragon da cau hinh.
5. Tao tai khoan Admin bang `bin/create-admin.php` neu chua co Admin.

## I. Huong dan import database

- Khong import lai `database/schema.sql` vao database dang su dung.
- Backup `autocare_hub` truoc moi migration.
- Database live hien tai da du cac bang nghiep vu, khong can migration moi cho cac thay doi trong bao cao nay.
- Neu tao moi moi truong, chay migration theo README va dung `database/phpmyadmin_setup.sql`.

## J. Danh gia muc do hoan thien

- Nen tang MVC, phan quyen, CSRF, session, prepared statements: kha tot.
- Truy van va rang buoc database: kha tot.
- Luong hủy lich: da khoa ly do o server.
- Luong thanh toan: giu nguyen tinh nang da co tren `main`, bo sung chan tao giao dich pending trung lap.
- Quan ly lien he: da bo sung cho Admin.
- Toan bo code da qua PHP lint va smoke test route/database.

Checkpoint Git truoc khi sua: branch `backup/pre-drivehub-audit`.
