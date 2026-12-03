<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Faq;
use InvalidArgumentException;
use PDOException;

final class FaqController extends Controller
{
    /** @param array<string, string|int> $databaseConfig */
    public function __construct(private readonly array $databaseConfig)
    {
    }

    /** Danh sách câu hỏi thường gặp (khách hàng) */
    public function index(Request $request): Response
    {
        $categoryInput = $request->input('category', '');
        $category = is_string($categoryInput) ? trim($categoryInput) : '';

        $model = new Faq(Database::connection($this->databaseConfig));
        $faqs = $model->listActive($category === '' ? null : $category);
        $categories = $model->listCategories();

        return $this->view('faq/index', [
            'faqs' => $faqs,
            'categories' => $categories,
            'category' => $category,
            'userRole' => $_SESSION['user_role'] ?? null,
            'userName' => $_SESSION['user_name'] ?? null,
        ]);
    }

    /** Quản lý FAQ (admin) - danh sách */
    public function adminIndex(Request $request): Response
    {
        $keywordInput = $request->input('q', '');
        $keyword = is_string($keywordInput) ? trim($keywordInput) : '';

        $model = new Faq(Database::connection($this->databaseConfig));
        $faqs = $model->listAll();
        $categories = $model->listCategories();

        if ($keyword !== '') {
            $kw = mb_strtolower($keyword, 'UTF-8');
            $faqs = array_values(array_filter($faqs, static function (array $faq) use ($kw): bool {
                return mb_strpos(mb_strtolower((string) ($faq['question'] ?? ''), 'UTF-8'), $kw, 0, 'UTF-8') !== false
                    || mb_strpos(mb_strtolower((string) ($faq['answer'] ?? ''), 'UTF-8'), $kw, 0, 'UTF-8') !== false;
            }));
        }

        return $this->view('admin/faq/index', [
            'faqs' => $faqs,
            'categories' => $categories,
            'keyword' => $keyword,
            'success' => flash('success'),
            'error' => flash('error'),
        ]);
    }

    /** Thêm / cập nhật FAQ (admin) */
    public function save(Request $request): Response
    {
        $faqIdInput = $request->input('faq_id');
        $faqId = $faqIdInput === '' || $faqIdInput === null ? null : filter_var($faqIdInput, FILTER_VALIDATE_INT);
        $question = is_string($request->input('question')) ? trim($request->input('question')) : '';
        $answer = is_string($request->input('answer')) ? trim($request->input('answer')) : '';
        $category = is_string($request->input('category')) ? trim($request->input('category')) : null;
        if ($category !== null && $category === '') {
            $category = null;
        }
        $sortOrder = filter_var($request->input('sort_order', '0'), FILTER_VALIDATE_INT);
        if ($sortOrder === false || $sortOrder < 0) {
            $sortOrder = 0;
        }
        $statusInput = $request->input('status', '1');
        $status = is_string($statusInput) && in_array($statusInput, ['0', '1'], true) ? (int) $statusInput : 1;

        $errors = [];
        if (!Validator::stringLength($question, 3, 255)) {
            $errors['question'] = 'Câu hỏi phải có từ 3 đến 255 ký tự.';
        }
        if (!Validator::stringLength($answer, 10, 5000)) {
            $errors['answer'] = 'Câu trả lời phải có từ 10 đến 5.000 ký tự.';
        }

        if ($errors !== []) {
            flash('error', 'Vui lòng kiểm tra lại thông tin câu hỏi.');
            return Response::redirect(url('admin/faq'));
        }

        try {
            (new Faq(Database::connection($this->databaseConfig)))->save(
                $faqId,
                $question,
                $answer,
                $category,
                $sortOrder,
                $status
            );
            flash('success', $faqId === null ? 'Đã thêm câu hỏi thường gặp.' : 'Đã cập nhật câu hỏi thường gặp.');
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
        } catch (PDOException $exception) {
            error_log('FAQ save failed: ' . $exception->getMessage());
            flash('error', 'Không thể lưu câu hỏi do lỗi cơ sở dữ liệu.');
        }

        return Response::redirect(url('admin/faq'));
    }

    /** Thay đổi trạng thái hiển thị/ẩn FAQ (admin) */
    public function toggleStatus(Request $request, array $parameters): Response
    {
        $faqId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($faqId === false || $faqId < 1) {
            flash('error', 'Mã câu hỏi không hợp lệ.');
            return Response::redirect(url('admin/faq'));
        }

        try {
            $next = (new Faq(Database::connection($this->databaseConfig)))->toggleStatus($faqId);
            if ($next === null) {
                flash('error', 'Không tìm thấy câu hỏi.');
            } else {
                flash('success', $next === 1 ? 'Đã hiển thị câu hỏi.' : 'Đã ẩn câu hỏi.');
            }
        } catch (\Throwable $exception) {
            error_log('FAQ toggle failed: ' . $exception->getMessage());
            flash('error', 'Không thể cập nhật trạng thái câu hỏi.');
        }

        return Response::redirect(url('admin/faq'));
    }

    /** Xóa FAQ (admin) */
    public function delete(Request $request, array $parameters): Response
    {
        $faqId = filter_var($parameters['id'] ?? null, FILTER_VALIDATE_INT);
        if ($faqId === false || $faqId < 1) {
            flash('error', 'Mã câu hỏi không hợp lệ.');
            return Response::redirect(url('admin/faq'));
        }

        try {
            (new Faq(Database::connection($this->databaseConfig)))->delete($faqId);
            flash('success', 'Đã xóa câu hỏi thường gặp.');
        } catch (InvalidArgumentException $exception) {
            flash('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            error_log('FAQ delete failed: ' . $exception->getMessage());
            flash('error', 'Không thể xóa câu hỏi.');
        }

        return Response::redirect(url('admin/faq'));
    }
}