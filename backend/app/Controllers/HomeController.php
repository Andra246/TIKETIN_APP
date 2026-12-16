<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class HomeController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $eventModel = new EventModel();

        // =====================================
        // 1. AMBIL INPUT SEARCH DAN KATEGORI
        // =====================================

        $search = trim((string) $this->request->getGet('search'));
        $categoryId = $this->request->getGet('category');

        // Validasi kategori
        if (
            $categoryId === null ||
            $categoryId === '' ||
            !ctype_digit((string) $categoryId)
        ) {
            $categoryId = '';
        }

        // =====================================
        // 2. AMBIL SEMUA KATEGORI
        // =====================================

        $categories = $db->table('event_categories')
            ->orderBy('category_name', 'ASC')
            ->get()
            ->getResultArray();

        // =====================================
        // 3. QUERY EVENT
        // =====================================

        $builder = $eventModel
            ->select('
                events.*,
                event_categories.category_name,
                (
                    SELECT MIN(tc.price)
                    FROM ticket_categories tc
                    WHERE tc.event_id = events.id
                    AND tc.status = "active"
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
            ')
            ->join(
                'event_categories',
                'event_categories.id = events.category_id',
                'left'
            )
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));

        // =====================================
        // 4. FITUR SEARCH EVENT
        // =====================================

        if ($search !== '') {
            $builder->groupStart()
                ->like('events.event_name', $search)
                ->orLike('events.artist_name', $search)
                ->orLike('events.venue', $search)
                ->groupEnd();
        }

        // =====================================
        // 5. FILTER KATEGORI
        // =====================================

        if ($categoryId !== '') {
            $builder->where(
                'events.category_id',
                (int) $categoryId
            );
        }

        // =====================================
        // 6. HANYA EVENT DENGAN TIKET TERSEDIA
        // =====================================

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

        // =====================================
        // 7. URUTKAN EVENT BERDASARKAN TANGGAL
        // =====================================

        $events = $builder
            ->orderBy('events.event_date', 'ASC')
            ->findAll();

        // =====================================
        // 8. KIRIM DATA KE LANDING PAGE
        // =====================================

        return view('landing/index', [
            'events' => $events,
            'categories' => $categories,
            'search' => $search,
            'selectedCategory' => $categoryId,
        ]);
    }
}
