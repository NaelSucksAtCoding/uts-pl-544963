<?php

namespace App\Http\Requests;

use App\Models\Pembayaran;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi bentuk data saja. Aturan DP minimal dan larangan lebih bayar dicek di
 * PembayaranController di dalam transaksi, karena butuh total pembayaran yang terkunci.
 */
class StorePembayaranRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jumlah' => ['required', 'integer', 'min:1'],
            'metode' => ['required', 'string', Rule::in(Pembayaran::METODE)],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
