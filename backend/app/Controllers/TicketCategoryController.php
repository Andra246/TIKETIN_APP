<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class TicketCategoryController extends BaseController
{
    private function checkAdmin()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ((int) session()->get('role_id') !== 1) {
            return redirect()->to('/')
                ->with('error', 'Halaman ini hanya untuk Admin.');
        }

        return null;
    }

    private function formatSaleDate($value)
    {
        if (empty($value)) {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d\TH:i', $value);

        if (!$date) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }


    // DAFTAR KATEGORI TIKET
    public function index()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $db = \Config\Database::connect();

        $categories = $db->table('ticket_categories')
            ->select('ticket_categories.*, events.event_name')
            ->join('events', 'events.id = ticket_categories.event_id')
            ->orderBy('events.event_name', 'ASC')
            ->orderBy('ticket_categories.price', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/ticket_categories/index', [
            'categories' => $categories
        ]);
    }

    // FORM TAMBAH KATEGORI
    public function create()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $events = (new EventModel())
            ->orderBy('event_name', 'ASC')
            ->findAll();

        return view('admin/ticket_categories/create', [
            'events' => $events
        ]);
    }

    // SIMPAN KATEGORI BARU
    public function store()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $rules = [
            'event_id' => 'required|integer',
            'ticket_name' => 'required|max_length[100]',
            'price' => 'required|decimal',
            'quota' => 'required|integer',
            'max_per_order' => 'required|integer',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $event = (new EventModel())->find(
            $this->request->getPost('event_id')
        );

        if (!$event) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Event tidak ditemukan.');
        }

        $quota = (int) $this->request->getPost('quota');
        $maxPerOrder = (int) $this->request->getPost('max_per_order');
        $price = (float) $this->request->getPost('price');

        if ($quota < 1 || $maxPerOrder < 1 || $price < 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Harga, kuota, atau batas pembelian tidak valid.');
        }

        $categoryModel = new TicketCategoryModel();

        $categoryModel->insert([
            'event_id' => $event['id'],
            'ticket_name' => trim($this->request->getPost('ticket_name')),
            'price' => $price,
            'quota' => $quota,
            'max_per_order' => $maxPerOrder,
            'sale_start' => $this->formatSaleDate(
                $this->request->getPost('sale_start')
            ),
            'sale_end' => $this->formatSaleDate(
                $this->request->getPost('sale_end')
            ),
            'status' => $this->request->getPost('status'),
            'reserved_qty' => 0,
            'sold_qty' => 0,
        ]);

        return redirect()->to('/admin/ticket-categories')
            ->with('success', 'Kategori tiket berhasil ditambahkan.');
    }

    // FORM EDIT KATEGORI
    public function edit($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $categoryModel = new TicketCategoryModel();
        $category = $categoryModel->find($id);

        if (!$category) {
            throw PageNotFoundException::forPageNotFound(
                'Kategori tiket tidak ditemukan.'
            );
        }

        $events = (new EventModel())
            ->orderBy('event_name', 'ASC')
            ->findAll();

        return view('admin/ticket_categories/edit', [
            'category' => $category,
            'events' => $events
        ]);
    }

    // UPDATE KATEGORI
    public function update($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $categoryModel = new TicketCategoryModel();
        $category = $categoryModel->find($id);

        if (!$category) {
            throw PageNotFoundException::forPageNotFound(
                'Kategori tiket tidak ditemukan.'
            );
        }

        $rules = [
            'event_id' => 'required|integer',
            'ticket_name' => 'required|max_length[100]',
            'price' => 'required|decimal',
            'quota' => 'required|integer',
            'max_per_order' => 'required|integer',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $event = (new EventModel())->find(
            $this->request->getPost('event_id')
        );

        if (!$event) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Event tidak ditemukan.');
        }

        $quota = (int) $this->request->getPost('quota');
        $maxPerOrder = (int) $this->request->getPost('max_per_order');
        $price = (float) $this->request->getPost('price');

        $minimumQuota = (int) $category['reserved_qty']
            + (int) $category['sold_qty'];

        if ($quota < $minimumQuota) {
            return redirect()->back()
                ->withInput()
                ->with(
                    'error',
                    'Kuota tidak boleh lebih kecil dari jumlah tiket yang sudah dipesan dan terjual (' . $minimumQuota . ').'
                );
        }

        if ($quota < 1 || $maxPerOrder < 1 || $price < 0) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Harga, kuota, atau batas pembelian tidak valid.');
        }

        $categoryModel->update($id, [
            'event_id' => $event['id'],
            'ticket_name' => trim($this->request->getPost('ticket_name')),
            'price' => $price,
            'quota' => $quota,
            'max_per_order' => $maxPerOrder,
            'sale_start' => $this->request->getPost('sale_start') ?: null,
            'sale_end' => $this->request->getPost('sale_end') ?: null,
            'status' => $this->request->getPost('status'),
        ]);

        return redirect()->to('/admin/ticket-categories')
            ->with('success', 'Kategori tiket berhasil diperbarui.');
    }

    // HAPUS KATEGORI
    public function delete($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $categoryModel = new TicketCategoryModel();
        $category = $categoryModel->find($id);

        if (!$category) {
            return redirect()->back()
                ->with('error', 'Kategori tiket tidak ditemukan.');
        }

        $db = \Config\Database::connect();

        $hasBooking = $db->table('booking_items')
            ->where('ticket_category_id', $id)
            ->countAllResults();

        if (
            $hasBooking > 0 ||
            (int) $category['reserved_qty'] > 0 ||
            (int) $category['sold_qty'] > 0
        ) {
            return redirect()->back()
                ->with(
                    'error',
                    'Kategori tidak bisa dihapus karena sudah memiliki riwayat pemesanan. Ubah status menjadi Inactive jika tidak ingin menjualnya lagi.'
                );
        }

        $categoryModel->delete($id);

        return redirect()->to('/admin/ticket-categories')
            ->with('success', 'Kategori tiket berhasil dihapus.');
    }
}
