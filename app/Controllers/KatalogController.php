<?php

namespace App\Controllers;

use App\Models\BookModel;

class KatalogController extends BaseController
{
    // Katalog publik (boleh tanpa login)
    // Katalog publik (boleh tanpa login)
    public function index()
    {
        $bookModel = new BookModel();
        
        // =====================================================================
        // 1. TANGKAP PARAMETER KLIK PENGGUNA
        // =====================================================================
        $q = trim((string) $this->request->getGet('q'));
        $tipe = $this->request->getGet('tipe') ?: 'semua';

        // =====================================================================
        // 2. AMBIL DAFTAR SUBJEK DARI TABEL MASTER (ATURAN BARU)
        // Ini memastikan semua subjek di tabel 'subjek' muncul di sidebar
        // biarpun belum ada bukunya!
        // =====================================================================
        $subjekModel = new \App\Models\SubjekModel();
        $masterSubjek = $subjekModel->orderBy('nama_subjek', 'ASC')->findAll();

        $subjectsArray = [];
        foreach ($masterSubjek as $s) {
            $subjectsArray[] = $s['nama_subjek']; // Ambil namanya saja
        }

        // =====================================================================
        // 3. TERAPKAN FILTER KE MODEL BUKU (PENCARIAN & FORMAT)
        // =====================================================================
        if ($q !== '') {
            $bookModel->groupStart()
                ->like('title_book', $q)
                ->orLike('author_book', $q)
                ->orLike('subjek', $q)
                ->groupEnd();
        }

        if ($tipe !== 'semua') {
            $bookModel->where('tipe', $tipe);
        }

        // =====================================================================
        // 4. EKSEKUSI PENGAMBILAN DATA BUKU
        // =====================================================================
        $bukuYangDifilter = $bookModel->orderBy('title_book', 'ASC')->findAll();

        // 5. Siapkan warna dasar (tones)
        $tones = [
            ['#f4f1ea','#a3967c'], ['#eaf1f4','#7c95a3'], 
            ['#f4eaef','#a37c90'], ['#eaf4ed','#7ca384'],
            ['#f4ecea','#a3837c'], ['#eceaf4','#817ca3']
        ];

        // 6. Kirim semua data ke View
        $data = [
            'title'    => 'Katalog Buku — LIBRIS',
            'books'    => $bukuYangDifilter, 
            'q'        => $q,
            'tipe'     => $tipe,
            'tones'    => $tones,
            'subjects' => $subjectsArray // <--- Sidebar akan mengambil dari Master Subjek!
        ];
        
        return view('katalog/index', $data);
    }

    // Detail buku (boleh tanpa login; aksi baca/pinjam/wishlist butuh login)
    public function detail($id = null)
    {
        $bookModel = new BookModel();
        $book = $bookModel->find($id);

        if (! $book) {
            throw new \CodeIgniter\Exceptions\PageNotFoundException('Buku tidak ditemukan');
        }

        $inWishlist = false;
        if (session('isLoggedIn') && session('role') === 'user') {
            $inWishlist = (new \App\Models\WishlistModel())
                ->where('id_user', session('id_user'))
                ->where('id_book', $id)
                ->countAllResults() > 0;
        }

        // ── Ulasan (untuk tab ULASAN) ──
        $reviews = (new \App\Models\BookReviewModel())
            ->select('book_reviews.*, users.name AS user_name')
            ->join('users', 'users.id_user = book_reviews.id_user', 'left')
            ->where('book_reviews.id_book', $id)
            ->orderBy('book_reviews.updated_at', 'DESC')
            ->findAll();
        $count = count($reviews);
        $avg   = $count ? array_sum(array_column($reviews, 'rating')) / $count : 0;
        $myReview = null;
        if (session('isLoggedIn')) {
            foreach ($reviews as $r) {
                if ((int) $r['id_user'] === (int) session('id_user')) { $myReview = $r; break; }
            }
        }

        // ── Rekomendasi (subjek mirip, lalu dilengkapi buku lain) ──
        $rekom  = [];
        $subjek = trim((string) ($book['subjek'] ?? ''));
        if ($subjek !== '') {
            $first = trim(explode(',', $subjek)[0]);
            $rekom = $bookModel->where('id_book !=', $id)->like('subjek', $first)
                ->orderBy('title_book', 'ASC')->findAll(4);
        }
        if (count($rekom) < 4) {
            $exclude = array_merge([$id], array_column($rekom, 'id_book'));
            $more = (new BookModel())->whereNotIn('id_book', $exclude)
                ->orderBy('id_book', 'DESC')->findAll(4 - count($rekom));
            $rekom = array_merge($rekom, $more);
        }

        // Siapkan warna dasar (tones) untuk rekomendasi di halaman detail
        $tones = [
            ['#f4f1ea','#a3967c'], ['#eaf1f4','#7c95a3'], 
            ['#f4eaef','#a37c90'], ['#eaf4ed','#7ca384'],
            ['#f4ecea','#a3837c'], ['#eceaf4','#817ca3']
        ];

        return view('katalog/detail', [
            'title'      => $book['title_book'] . ' — LIBRIS',
            'book'       => $book,
            'inWishlist' => $inWishlist,
            'reviews'    => $reviews,
            'avg'        => $avg,
            'count'      => $count,
            'myReview'   => $myReview,
            'rekom'      => $rekom,
            'tones'      => $tones, // Mencegah error warna pada buku rekomendasi
        ]);
    }
}