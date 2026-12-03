<?php

namespace App\Traits;

use Illuminate\Support\Facades\Notification;
use App\Http\Notifications\CommonNotification;
use App\Models\Contact;
use App\Models\EmailTemplate;

trait HasNotification
{
    public static function bootHasNotification()
    {
        static::created(function ($model) {
            if (request()->route() === null) return;

            // 1. Send notification to admin (wrapped in try/catch to protect lead submission)
            try {
                if ($model->status === Contact::STATUS_IS_SPAM) {
                    $emails = array_filter(array_map('trim', explode(',', config('contact.mail_spam', ''))));

                    $data['mail_title'] = config('contact.message.new_spam', 'Thông báo nhận được Spam');
                    $data = array_merge($data, $model->data ?? []);

                    $route = config('contact.types.' . $model->type . '.route', 'contacts');
                    $data['url'] = route(current_locale() . '.admin.' . $route . '.form', ['id' => $model->id]);

                    foreach ($emails as $email) {
                        if (!empty($email)) {
                            Notification::route('mail', $email)
                                ->notify(new CommonNotification($data));
                        }
                    }
                } else {
                    $notificationTo = notification_to();
                    $emails = !empty($notificationTo) ? array_filter(array_map('trim', explode(',', $notificationTo))) : [];

                    $data = [
                        'mail_title' => config('contact.message.new_contact', 'Bạn nhận được liên hệ mới'),
                    ];

                    if (method_exists($model, 'transformEmail')) {
                        $data = array_merge($data, $model->transformEmail());
                    } elseif (is_array($model->data)) {
                        $data = array_merge($data, $model->data);
                    }

                    foreach ($emails as $email) {
                        if (!empty($email)) {
                            Notification::route('mail', $email)
                                ->notify(new CommonNotification($data));
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Log::error('HasNotification: Admin email notification failed: ' . $e->getMessage(), [
                    'contact_id' => $model->id ?? null,
                    'type'       => $model->type ?? null,
                    'exception'  => $e,
                ]);
            }

            // 2. Send confirmation to customer (wrapped in try/catch to protect lead submission)
            try {
                $data = $model->data ?? [];
                if (method_exists($model, 'transformEmailDetails')) {
                    $transformedData = $model->transformEmailDetails();
                    if (is_array($transformedData)) {
                        $data = array_merge($data, $transformedData);
                    }

                    if (isset($data['File CV']['CV 1'])) {
                        $data['File CV']['CV 1'] = 'File CV: <a href="' . $data['File CV']['CV 1'] . '">' . $data['File CV']['CV 1'] . '</a>';
                    }
                }

                $emailTo = $data['Email'] ?? $data['email'] ?? null;
                if (!empty($emailTo)) {
                    $template = EmailTemplate::active()
                        ->where('type', $model->type)
                        ->first();

                    if ($template) {
                        $subject = $template->subject;
                        $content = $template->content;

                        // Map common aliases
                        $data['Name'] = $data['Name'] ?? $data['Họ và tên'] ?? $data['name'] ?? '';
                        $data['Email'] = $data['Email'] ?? $data['email'] ?? '';
                        $data['Phone'] = $data['Phone'] ?? $data['Số điện thoại'] ?? $data['phone'] ?? '';
                        $data['Note'] = $data['Note'] ?? $data['Nội dung cần hỗ trợ'] ?? $data['Lời nhắn'] ?? $data['note'] ?? '';
                        $data['Service'] = $data['Service'] ?? $data['Dịch vụ'] ?? $data['Dịch vụ quan tâm'] ?? '';
                        $data['Job'] = $data['Job'] ?? $data['Công việc'] ?? '';
                        $data['Company'] = $data['Company'] ?? $data['Tên công ty/ Đơn vị'] ?? $data['company'] ?? '';
                        $data['company'] = $data['company'] ?? $data['Company'];
                        $data['LeadType'] = $data['LeadType'] ?? $data['Loại yêu cầu'] ?? $data['lead_type_label'] ?? $data['lead_type'] ?? '';
                        $data['lead_type'] = $data['lead_type'] ?? '';
                        $data['loai_yeu_cau'] = $data['loai_yeu_cau'] ?? $data['Loại yêu cầu'] ?? $data['lead_type_label'] ?? '';
                        $data['Application'] = $data['Application'] ?? $data['Ứng dụng'] ?? $data['application'] ?? '';
                        $data['application'] = $data['application'] ?? $data['Application'];
                        $data['ung_dung'] = $data['ung_dung'] ?? $data['Application'];
                        $data['ProductCode'] = $data['ProductCode'] ?? $data['Mã sản phẩm'] ?? $data['product_code'] ?? '';
                        $data['product_code'] = $data['product_code'] ?? $data['ProductCode'];
                        $data['ma_san_pham'] = $data['ma_san_pham'] ?? $data['ProductCode'];
                        $data['Quantity'] = $data['Quantity'] ?? $data['Số lượng dự kiến'] ?? $data['quantity'] ?? '';
                        $data['quantity'] = $data['quantity'] ?? $data['Quantity'];
                        $data['so_luong'] = $data['so_luong'] ?? $data['Quantity'];
                        $data['DeliveryTime'] = $data['DeliveryTime'] ?? $data['Thời gian giao hàng mong muốn'] ?? $data['delivery_time'] ?? '';
                        $data['delivery_time'] = $data['delivery_time'] ?? $data['DeliveryTime'];
                        $data['thoi_gian_giao_hang'] = $data['thoi_gian_giao_hang'] ?? $data['DeliveryTime'];

                        foreach ($data as $key => $value) {
                            if (is_string($value)) {
                                $subject = str_replace('{{' . $key . '}}', $value, $subject);
                                $content = str_replace('{{' . $key . '}}', $value, $content);
                            }
                        }

                        $data['mail_title'] = $subject;
                        $data['custom_body'] = $content;
                    } else {
                        $data['mail_title'] = config('contact.message.success_form', 'Chúc mừng bạn gửi form thành công');
                    }

                    Notification::route('mail', $emailTo)
                        ->notify(new CommonNotification($data));
                }
            } catch (\Throwable $e) {
                \Log::error('HasNotification: Customer confirmation email failed: ' . $e->getMessage(), [
                    'contact_id' => $model->id ?? null,
                    'type'       => $model->type ?? null,
                    'exception'  => $e,
                ]);
            }
        });
    }
}
