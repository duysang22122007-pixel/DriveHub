<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\ContactMessage;
use App\Models\Service;
use PDOException;

final class HomeController extends Controller
{
    /**
     * @param array<string, string|int> $databaseConfig
     * @param array<string, string|null> $garage
     */
    public function __construct(
        private readonly array $databaseConfig,
        private readonly array $garage
    ) {
    }

    public function index(): Response
    {   
        $services = (new Service(Database::connection($this->databaseConfig)))->listFeatured(6);

        return $this->view('home', [
            'services' => $services,
            'garage' => $this->garage,
            'userRole' => $_SESSION['user_role'] ?? null,
            'userName' => $_SESSION['user_name'] ?? null,
        ]);
    }

    public function about(): Response
    {
        return $this->view('about', [
            'garage' => $this->garage,
            'userRole' => $_SESSION['user_role'] ?? null,
            'userName' => $_SESSION['user_name'] ?? null,
        ]);
    }

    public function contact(): Response
    {
        return $this->view('contact', [
            'garage' => $this->garage,
            'userRole' => $_SESSION['user_role'] ?? null,
            'userName' => $_SESSION['user_name'] ?? null,
            'success' => flash('success'),
            'error' => flash('error'),
            'errors' => errors(),
            'old' => old(),
        ]);
    }

    public function submitContact(Request $request): Response
    {
        $fullName = is_string($request->input('full_name')) ? trim($request->input('full_name')) : '';
        $email = is_string($request->input('email')) ? trim($request->input('email')) : '';
        $phone = is_string($request->input('phone')) ? trim($request->input('phone')) : '';
        $subject = is_string($request->input('subject')) ? trim($request->input('subject')) : '';
        $message = is_string($request->input('message')) ? trim($request->input('message')) : '';

        $errors = [];
        if (!preg_match('/\A.{2,100}\z/u', $fullName)) {
            $errors['full_name'] = 'Họ và tên phải có từ 2 đến 100 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if (!preg_match('/\A[0-9+\s().-]{8,20}\z/u', $phone)) {
            $errors['phone'] = 'Số điện thoại không hợp lệ.';
        }
        if (!in_array($subject, ['tuvan', 'lichhen', 'baogia', 'khac'], true)) {
            $errors['subject'] = 'Vui lòng chọn chủ đề liên hệ.';
        }
        if (!preg_match('/\A.{10,5000}\z/us', $message)) {
            $errors['message'] = 'Nội dung tin nhắn phải có từ 10 đến 5.000 ký tự.';
        }

        if ($errors !== []) {
            flash_input($errors, [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'subject' => $subject,
                'message' => $message,
            ]);
            flash('error', 'Vui lòng kiểm tra lại thông tin liên hệ.');
            return Response::redirect(url('contact'));
        }

        try {
            (new ContactMessage(Database::connection($this->databaseConfig)))->create(
                $fullName,
                $email,
                $phone,
                $subject,
                $message
            );
        } catch (PDOException $exception) {
            error_log('Contact message save failed: ' . $exception->getMessage());
            flash('error', 'Không thể gửi tin nhắn lúc này. Vui lòng thử lại sau.');
            flash_input([], [
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'subject' => $subject,
                'message' => $message,
            ]);
            return Response::redirect(url('contact'));
        }

        flash('success', 'Tin nhắn của bạn đã được ghi nhận. Chúng tôi sẽ phản hồi sớm nhất có thể.');
        return Response::redirect(url('contact'));
    }
}
