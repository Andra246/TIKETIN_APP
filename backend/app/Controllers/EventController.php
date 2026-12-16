<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class EventController extends BaseController
{
    // =========================================
    // CEK AKSES ADMIN
    // =========================================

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


    // =========================================
    // HELPER UPLOAD POSTER
    // Mendukung JPG, JPEG, JFIF, PNG, WEBP
    // =========================================

    private function uploadPoster($poster)
    {
        if (!$poster || $poster->getError() === UPLOAD_ERR_NO_FILE) {
            return [
                'name' => null,
                'error' => null
            ];
        }

        if (!$poster->isValid() || $poster->hasMoved()) {
            return [
                'name' => null,
                'error' => 'File poster gagal diupload. Silakan coba kembali.'
            ];
        }

        $allowedExtensions = [
            'jpg',
            'jpeg',
            'jfif',
            'png',
            'webp'
        ];

        $allowedMimeTypes = [
            'image/jpeg',
            'image/pjpeg',
            'image/png',
            'image/webp'
        ];

        $extension = strtolower($poster->getClientExtension());
        $mimeType = strtolower($poster->getMimeType());

        if (!in_array($extension, $allowedExtensions, true)) {
            return [
                'name' => null,
                'error' => 'Format poster harus JPG, JPEG, JFIF, PNG, atau WEBP.'
            ];
        }

        if (!in_array($mimeType, $allowedMimeTypes, true)) {
            return [
                'name' => null,
                'error' => 'File yang diupload bukan gambar dengan format yang valid.'
            ];
        }

        if ($poster->getSizeByUnit('mb') > 3) {
            return [
                'name' => null,
                'error' => 'Ukuran poster maksimal 3 MB.'
            ];
        }

        $uploadPath = FCPATH . 'assets/image/';

        if (!is_dir($uploadPath)) {
            if (!mkdir($uploadPath, 0775, true) && !is_dir($uploadPath)) {
                return [
                    'name' => null,
                    'error' => 'Folder penyimpanan poster gagal dibuat.'
                ];
            }
        }

        if (!is_writable($uploadPath)) {
            return [
                'name' => null,
                'error' => 'Folder penyimpanan poster tidak dapat ditulisi.'
            ];
        }

        $posterName = $poster->getRandomName();

        try {
            $poster->move($uploadPath, $posterName);
        } catch (\Throwable $e) {
            log_message('error', 'Upload poster gagal: ' . $e->getMessage());

            return [
                'name' => null,
                'error' => 'Poster gagal disimpan. Silakan periksa folder penyimpanan.'
            ];
        }

        return [
            'name' => $posterName,
            'error' => null
        ];
    }


    // =========================================
    // DAFTAR SEMUA EVENT CUSTOMER
    // =========================================

    public function customerIndex()
    {
        $db = \Config\Database::connect();
        $eventModel = new EventModel();

        $search = trim((string) $this->request->getGet('search'));
        $categoryId = $this->request->getGet('category');

        if (
            $categoryId === null ||
            $categoryId === '' ||
            !ctype_digit((string) $categoryId)
        ) {
            $categoryId = '';
        }

        // AMBIL KATEGORI

        $categories = $db->table('event_categories')
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        // QUERY EVENT

        $builder = $eventModel
            ->select("
                events.*,
                event_categories.category_name,
                (
                    SELECT MIN(tc.price)
                    FROM ticket_categories tc
                    WHERE tc.event_id = events.id
                    AND tc.status = 'active'
                    AND (
                        tc.sale_start IS NULL
                        OR tc.sale_start <= NOW()
                    )
                    AND (
                        tc.sale_end IS NULL
                        OR tc.sale_end >= NOW()
                    )
                    AND (
                        tc.quota > tc.reserved_qty + tc.sold_qty
                    )
                ) AS starting_price
            ")
            ->join(
                'event_categories',
                'event_categories.id = events.category_id',
                'left'
            )
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));

        // SEARCH EVENT

        if ($search !== '') {
            $builder->groupStart()
                ->like('events.event_name', $search)
                ->orLike('events.artist_name', $search)
                ->orLike('events.venue', $search)
                ->groupEnd();
        }

        // FILTER KATEGORI

        if ($categoryId !== '') {
            $builder->where(
                'events.category_id',
                (int) $categoryId
            );
        }

        // CEK KETERSEDIAAN TIKET

        $builder->where("
            EXISTS (
                SELECT 1
                FROM ticket_categories tc
                WHERE tc.event_id = events.id
                AND tc.status = 'active'
                AND (
                    tc.sale_start IS NULL
                    OR tc.sale_start <= NOW()
                )
                AND (
                    tc.sale_end IS NULL
                    OR tc.sale_end >= NOW()
                )
                AND (
                    tc.quota > tc.reserved_qty + tc.sold_qty
                )
            )
        ", null, false);

        // AMBIL DATA EVENT

        $events = $builder
            ->orderBy('events.event_date', 'ASC')
            ->findAll();

        return view('events/index', [
            'events' => $events,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
        ]);
    }


    // =========================================
    // DETAIL EVENT CUSTOMER
    // =========================================

    public function show($slug)
    {
        $eventModel = new EventModel();
        $ticketModel = new TicketCategoryModel();

        $event = $eventModel
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (!$event) {
            throw PageNotFoundException::forPageNotFound(
                'Event tidak ditemukan.'
            );
        }

        $ticketCategories = $ticketModel
            ->where('event_id', $event['id'])
            ->where('status', 'active')
            ->orderBy('price', 'ASC')
            ->findAll();

        return view('events/detail', [
            'event' => $event,
            'ticketCategories' => $ticketCategories,
        ]);
    }


    // =========================================
    // DAFTAR EVENT ADMIN
    // =========================================

    public function index()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $eventModel = new EventModel();

        $events = $eventModel
            ->select('events.*, event_categories.category_name')
            ->join(
                'event_categories',
                'event_categories.id = events.category_id'
            )
            ->orderBy('events.created_at', 'DESC')
            ->findAll();

        return view('admin/events/index', [
            'events' => $events,
        ]);
    }


    // =========================================
    // FORM TAMBAH EVENT
    // =========================================

    public function create()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $db = \Config\Database::connect();

        $categories = $db->table('event_categories')
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/events/create', [
            'categories' => $categories,
        ]);
    }


    // =========================================
    // SIMPAN EVENT BARU
    // =========================================

    public function store()
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $rules = [
            'category_id' => 'required|integer',
            'event_name' => 'required|max_length[150]',
            'artist_name' => 'required|max_length[150]',
            'event_date' => 'required|valid_date[Y-m-d]',
            'start_time' => 'required',
            'venue' => 'required|max_length[150]',
            'status' => 'required|in_list[draft,published,cancelled,completed]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $eventModel = new EventModel();

        $eventName = trim($this->request->getPost('event_name'));

        $slug = url_title($eventName, '-', true);

        // PASTIKAN SLUG UNIK

        $originalSlug = $slug;
        $counter = 1;

        while ($eventModel->where('slug', $slug)->first()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        // UPLOAD POSTER

        $poster = $this->request->getFile('poster');
        $upload = $this->uploadPoster($poster);

        if ($upload['error'] !== null) {
            return redirect()->back()
                ->withInput()
                ->with('error', $upload['error']);
        }

        $posterName = $upload['name'];

        // SIMPAN EVENT

        $eventModel->insert([
            'category_id' => $this->request->getPost('category_id'),
            'event_name' => $eventName,
            'slug' => $slug,
            'artist_name' => trim($this->request->getPost('artist_name')),
            'description' => $this->request->getPost('description'),
            'poster' => $posterName,
            'event_date' => $this->request->getPost('event_date'),
            'start_time' => $this->request->getPost('start_time'),
            'end_time' => $this->request->getPost('end_time') ?: null,
            'venue' => trim($this->request->getPost('venue')),
            'address' => $this->request->getPost('address'),
            'status' => $this->request->getPost('status'),
        ]);

        return redirect()->to('/admin/events')
            ->with('success', 'Event berhasil ditambahkan.');
    }


    // =========================================
    // FORM EDIT EVENT
    // =========================================

    public function edit($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $eventModel = new EventModel();

        $event = $eventModel->find($id);

        if (!$event) {
            throw PageNotFoundException::forPageNotFound(
                'Event tidak ditemukan.'
            );
        }

        $db = \Config\Database::connect();

        $categories = $db->table('event_categories')
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/events/edit', [
            'event' => $event,
            'categories' => $categories,
        ]);
    }


    // =========================================
    // UPDATE EVENT
    // =========================================

    public function update($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $eventModel = new EventModel();

        $event = $eventModel->find($id);

        if (!$event) {
            throw PageNotFoundException::forPageNotFound(
                'Event tidak ditemukan.'
            );
        }

        $rules = [
            'category_id' => 'required|integer',
            'event_name' => 'required|max_length[150]',
            'artist_name' => 'required|max_length[150]',
            'event_date' => 'required|valid_date[Y-m-d]',
            'start_time' => 'required',
            'venue' => 'required|max_length[150]',
            'status' => 'required|in_list[draft,published,cancelled,completed]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $eventName = trim($this->request->getPost('event_name'));

        $slug = url_title($eventName, '-', true);

        $existingSlug = $eventModel
            ->where('slug', $slug)
            ->where('id !=', $id)
            ->first();

        if ($existingSlug) {
            $slug .= '-' . $id;
        }

        $data = [
            'category_id' => $this->request->getPost('category_id'),
            'event_name' => $eventName,
            'slug' => $slug,
            'artist_name' => trim($this->request->getPost('artist_name')),
            'description' => $this->request->getPost('description'),
            'event_date' => $this->request->getPost('event_date'),
            'start_time' => $this->request->getPost('start_time'),
            'end_time' => $this->request->getPost('end_time') ?: null,
            'venue' => trim($this->request->getPost('venue')),
            'address' => $this->request->getPost('address'),
            'status' => $this->request->getPost('status'),
        ];

        // POSTER BARU BERSIFAT OPSIONAL

        $poster = $this->request->getFile('poster');

        $upload = $this->uploadPoster($poster);

        if ($upload['error'] !== null) {
            return redirect()->back()
                ->withInput()
                ->with('error', $upload['error']);
        }

        $oldPosterPath = null;

        if ($upload['name'] !== null) {
            $data['poster'] = $upload['name'];

            if (!empty($event['poster'])) {
                $oldPosterPath = FCPATH . 'assets/image/' . $event['poster'];
            }
        }

        // UPDATE DATA EVENT

        $eventModel->update($id, $data);

        // HAPUS POSTER LAMA SETELAH UPDATE

        if (
            $oldPosterPath !== null &&
            is_file($oldPosterPath)
        ) {
            unlink($oldPosterPath);
        }

        return redirect()->to('/admin/events')
            ->with('success', 'Event berhasil diperbarui.');
    }


    // =========================================
    // HAPUS EVENT
    // =========================================

    public function delete($id)
    {
        $access = $this->checkAdmin();

        if ($access !== null) {
            return $access;
        }

        $db = \Config\Database::connect();
        $eventModel = new EventModel();

        // PASTIKAN EVENT TERSEDIA

        $event = $eventModel->find($id);

        if (!$event) {
            return redirect()->to('/admin/events')
                ->with('error', 'Event tidak ditemukan.');
        }

        // CEK APAKAH EVENT SUDAH MEMILIKI BOOKING

        $hasBooking = $db->table('bookings')
            ->where('event_id', $id)
            ->countAllResults();

        if ($hasBooking > 0) {
            return redirect()->to('/admin/events')
                ->with(
                    'error',
                    'Event tidak bisa dihapus karena sudah memiliki booking. Ubah status menjadi Cancelled jika diperlukan.'
                );
        }

        // SIMPAN LOKASI POSTER LAMA

        $posterPath = null;

        if (!empty($event['poster'])) {
            $posterPath = FCPATH . 'assets/image/' . $event['poster'];
        }

        // MULAI TRANSAKSI DATABASE

        $db->transBegin();

        try {

            // 1. HAPUS KATEGORI TIKET MILIK EVENT

            $db->table('ticket_categories')
                ->where('event_id', $id)
                ->delete();

            // 2. HAPUS EVENT

            $deleted = $eventModel->delete($id);

            if (!$deleted || !$db->transStatus()) {
                throw new \RuntimeException(
                    'Gagal menghapus data event dari database.'
                );
            }

            // 3. COMMIT TRANSAKSI

            $db->transCommit();

        } catch (\Throwable $e) {

            // BATALKAN SEMUA PERUBAHAN JIKA GAGAL

            $db->transRollback();

            log_message(
                'error',
                'Gagal menghapus event ID ' . $id . ': ' . $e->getMessage()
            );

            return redirect()->to('/admin/events')
                ->with(
                    'error',
                    'Event gagal dihapus. Masih terdapat data lain yang terhubung atau terjadi kesalahan database.'
                );
        }

        // 4. HAPUS FILE POSTER SETELAH DATABASE BERHASIL

        if (
            $posterPath !== null &&
            is_file($posterPath)
        ) {
            if (!unlink($posterPath)) {
                log_message(
                    'warning',
                    'Gagal menghapus file poster event ID ' . $id
                );
            }
        }

        return redirect()->to('/admin/events')
            ->with('success', 'Event dan kategori tiket berhasil dihapus.');
    }
}
