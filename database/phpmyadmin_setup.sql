-- AutoCare Hub: additive setup for the existing autocare_hub database.
-- Select autocare_hub in phpMyAdmin before importing this file.
-- It does not drop or replace existing data.
USE autocare_hub;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_faqs_status_category_sort (status, category, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    subject ENUM('tuvan', 'lichhen', 'baogia', 'khac') NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'closed') NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_messages_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Gara có hỗ trợ giao nhận xe đến nhà không?',
       'Có, AutoCare Hub hỗ trợ dịch vụ giao nhận xe tại nhà. Bạn có thể chọn dịch vụ "Giao nhận xe tại nhà" khi đặt lịch hoặc liên hệ trực tiếp để được hỗ trợ.',
       'Dịch vụ', 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Gara có hỗ trợ giao nhận xe đến nhà không?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Tôi có thể hủy lịch hẹn sau khi đã đặt không?',
       'Có, khách hàng có thể hủy lịch hẹn thông qua mục "Lịch hẹn" trong tài khoản. Nếu lịch đã được gara xác nhận, vui lòng liên hệ trực tiếp để được hỗ trợ.',
       'Lịch hẹn', 2, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Tôi có thể hủy lịch hẹn sau khi đã đặt không?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Phí sửa chữa được tính toán như thế nào?',
       'Tổng tiền hóa đơn được tính từ các hạng mục sửa chữa, phụ tùng thay thế và công việc thực hiện. Bạn có thể xem chi tiết chi phí trong mục "Hóa đơn" trước khi thanh toán.',
       'Hóa đơn', 3, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Phí sửa chữa được tính toán như thế nào?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Thời gian bảo dưỡng định kỳ thường mất bao lâu?',
       'Thời gian bảo dưỡng định kỳ thường từ 45 đến 120 phút tùy vào gói dịch vụ. Bạn có thể xem thời lượng dự kiến tại trang chi tiết từng dịch vụ.',
       'Dịch vụ', 4, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Thời gian bảo dưỡng định kỳ thường mất bao lâu?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Tôi cần mang theo giấy tờ gì khi đưa xe sửa chữa?',
       'Vui lòng mang theo giấy phép lái xe, giấy chứng nhận đăng ký xe và thẻ bảo hiểm (nếu có) để gara hỗ trợ nhanh nhất.',
       'Lịch hẹn', 5, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Tôi cần mang theo giấy tờ gì khi đưa xe sửa chữa?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Có thể thanh toán qua các phương thức nào?',
       'AutoCare Hub hỗ trợ thanh toán tiền mặt, chuyển khoản ngân hàng và thanh toán trực tuyến qua cổng thanh toán.',
       'Hóa đơn', 6, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Có thể thanh toán qua các phương thức nào?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Lịch sử bảo dưỡng của tôi được lưu ở đâu?',
       'Tất cả lịch sử bảo dưỡng, phiếu sửa chữa và hóa đơn được lưu trữ trong tài khoản của bạn tại mục "Tiến độ" và "Hóa đơn".',
       'Tài khoản', 7, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Lịch sử bảo dưỡng của tôi được lưu ở đâu?');

INSERT INTO faqs (question, answer, category, sort_order, status)
SELECT 'Tôi có thể cập nhật thông tin xe của mình không?',
       'Có, bạn có thể thêm, sửa hoặc xóa phương tiện trong mục "Xe của tôi" trong tài khoản.',
       'Tài khoản', 8, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question = 'Tôi có thể cập nhật thông tin xe của mình không?');
