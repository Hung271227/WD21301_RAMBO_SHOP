<?php
require_once 'Database.php';

class Product
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    // SELECT chung: kèm điểm đánh giá trung bình và số lượt đánh giá
    private function base()
    {
        return "SELECT s.*, d.TenDM,
                    (SELECT ROUND(AVG(DanhGia), 1) FROM binh_luan b WHERE b.MaSP = s.MaSP) AS Diem,
                    (SELECT COUNT(*) FROM binh_luan b WHERE b.MaSP = s.MaSP) AS SoDG
                FROM san_pham s
                JOIN danh_muc d ON d.MaDM = s.MaDM ";
    }

    // ===== PHÍA KHÁCH =====

    // Lọc theo: q, cat, min, max, age, pieces, sale, instock; có sắp xếp và phân trang
    public function search($f, $limit = 12, $offset = 0)
    {
        [$where, $params] = $this->filterSql($f);
        $order = $this->orderSql($f['sort'] ?? 'new');

        $sql = $this->base()
             . "WHERE $where
                ORDER BY $order
                LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        return $this->db->getAll($sql, $params);
    }

    public function countSearch($f)
    {
        [$where, $params] = $this->filterSql($f);

        $sql = "SELECT COUNT(*)
                FROM san_pham s
                JOIN danh_muc d ON d.MaDM = s.MaDM
                WHERE $where";

        return (int)$this->db->value($sql, $params);
    }

    private function filterSql($f)
    {
        $where  = ['s.TrangThai = 1', 'd.TrangThai = 1'];
        $params = [];

        // Tìm theo từ khóa
        if (!empty($f['q'])) {
            $where[] = '(s.TenSP LIKE ? OR s.MaHang LIKE ? OR d.TenDM LIKE ?)';
            $keyword = '%' . $f['q'] . '%';
            array_push($params, $keyword, $keyword, $keyword);
        }

        // Lọc theo danh mục
        if (!empty($f['cat'])) {
            $ids = array_map('intval', (array)$f['cat']);
            $where[] = 's.MaDM IN (' . implode(',', $ids) . ')';
        }

        // Lọc theo khoảng giá
        if (!empty($f['min'])) {
            $where[]  = 's.Gia >= ?';
            $params[] = (int)$f['min'];
        }
        if (!empty($f['max'])) {
            $where[]  = 's.Gia <= ?';
            $params[] = (int)$f['max'];
        }

        // Lọc theo độ tuổi
        if (!empty($f['age'])) {
            $conditions = [];

            foreach ((array)$f['age'] as $age) {
                switch ((int)$age) {
                    case 4:
                        $conditions[] = '(CAST(s.DoTuoi AS UNSIGNED) BETWEEN 1 AND 7)';
                        break;
                    case 8:
                        $conditions[] = '(CAST(s.DoTuoi AS UNSIGNED) BETWEEN 8 AND 11)';
                        break;
                    case 12:
                        $conditions[] = '(CAST(s.DoTuoi AS UNSIGNED) BETWEEN 12 AND 17)';
                        break;
                    case 18:
                        $conditions[] = '(CAST(s.DoTuoi AS UNSIGNED) >= 16)';
                        break;
                }
            }

            if ($conditions) {
                $where[] = '(' . implode(' OR ', $conditions) . ')';
            }
        }

        // Lọc theo số mảnh
        if (!empty($f['pieces'])) {
            $conditions = [];

            foreach ((array)$f['pieces'] as $range) {
                switch ($range) {
                    case 'lt500':
                        $conditions[] = '(s.SoManh > 0 AND s.SoManh < 500)';
                        break;
                    case '500-1500':
                        $conditions[] = '(s.SoManh BETWEEN 500 AND 1500)';
                        break;
                    case '1500-3000':
                        $conditions[] = '(s.SoManh BETWEEN 1501 AND 3000)';
                        break;
                    case 'gt3000':
                        $conditions[] = '(s.SoManh > 3000)';
                        break;
                }
            }

            if ($conditions) {
                $where[] = '(' . implode(' OR ', $conditions) . ')';
            }
        }

        // Đang giảm giá / còn hàng
        if (!empty($f['sale'])) {
            $where[] = 's.GiaGoc > s.Gia';
        }
        if (!empty($f['instock'])) {
            $where[] = 's.SoLuongTonKho > 0';
        }

        return [implode(' AND ', $where), $params];
    }

    private function orderSql($sort)
    {
        switch ($sort) {
            case 'price_asc':
                return 's.Gia ASC';
            case 'price_desc':
                return 's.Gia DESC';
            case 'rating':
                return 'Diem DESC, SoDG DESC';
            case 'sale':
                return '(s.GiaGoc - s.Gia) / NULLIF(s.GiaGoc, 0) DESC';
            case 'best':
                return '(SELECT COALESCE(SUM(c.SoLuong), 0)
                         FROM chi_tiet_don_hang c
                         WHERE c.MaSP = s.MaSP) DESC';
            default:
                return 's.NgayTao DESC';
        }
    }

    public function newest($limit = 8, $days = null)
    {
        $where = "s.TrangThai = 1 AND d.TrangThai = 1";

        if ($days) {
            $where .= " AND s.NgayTao >= NOW() - INTERVAL " . (int)$days . " DAY";
        }

        $sql = $this->base()
             . "WHERE $where
                ORDER BY s.NgayTao DESC
                LIMIT " . (int)$limit;

        return $this->db->getAll($sql);
    }

    public function onSale($limit = 50)
    {
        $sql = $this->base()
             . "WHERE s.TrangThai = 1 AND d.TrangThai = 1 AND s.GiaGoc > s.Gia
                ORDER BY (s.GiaGoc - s.Gia) / s.GiaGoc DESC
                LIMIT " . (int)$limit;

        return $this->db->getAll($sql);
    }

    public function bestSellers($limit = 8)
    {
        $sql = $this->base()
             . "WHERE s.TrangThai = 1 AND d.TrangThai = 1
                ORDER BY (SELECT COALESCE(SUM(c.SoLuong), 0)
                          FROM chi_tiet_don_hang c
                          WHERE c.MaSP = s.MaSP) DESC,
                         s.NgayTao DESC
                LIMIT " . (int)$limit;

        return $this->db->getAll($sql);
    }

    public function visibleById($id)
    {
        $sql = $this->base()
             . "WHERE s.MaSP = ? AND s.TrangThai = 1 AND d.TrangThai = 1";

        return $this->db->getOne($sql, [$id]);
    }

    public function related($id, $cat, $limit = 4)
    {
        $sql = $this->base()
             . "WHERE s.MaSP <> ? AND s.MaDM = ? AND s.TrangThai = 1 AND d.TrangThai = 1
                ORDER BY s.NgayTao DESC
                LIMIT " . (int)$limit;

        return $this->db->getAll($sql, [$id, $cat]);
    }

    public function wishlistOf($kh)
    {
        $sql = $this->base()
             . "JOIN yeu_thich y ON y.MaSP = s.MaSP
                WHERE y.MaKH = ? AND s.TrangThai = 1
                ORDER BY y.MaYT DESC";

        return $this->db->getAll($sql, [$kh]);
    }

    // ===== ADMIN =====

    public function adminList($q = '', $cat = 0, $status = '')
    {
        $where  = ['1=1'];
        $params = [];

        if ($q !== '') {
            $where[]  = '(s.TenSP LIKE ? OR s.MaHang LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        if ($cat) {
            $where[]  = 's.MaDM = ?';
            $params[] = $cat;
        }
        if ($status !== '') {
            $where[]  = 's.TrangThai = ?';
            $params[] = (int)$status;
        }

        $sql = $this->base()
             . "WHERE " . implode(' AND ', $where)
             . " ORDER BY s.MaSP DESC";

        return $this->db->getAll($sql, $params);
    }

    public function find($id)
    {
        return $this->db->getOne("SELECT * FROM san_pham WHERE MaSP = ?", [$id]);
    }

    public function add($d)
    {
        $sql = "INSERT INTO san_pham
                    (MaDM, MaHang, TenSP, Gia, GiaGoc, SoLuongTonKho, SoManh, DoTuoi, MoTa, HinhAnh, TrangThai)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->db->action($sql, [
            $d['MaDM'],
            $d['MaHang'],
            $d['TenSP'],
            $d['Gia'],
            $d['GiaGoc'],
            $d['SoLuongTonKho'],
            $d['SoManh'],
            $d['DoTuoi'],
            $d['MoTa'],
            $d['HinhAnh'],
            $d['TrangThai'],
        ]);
    }

    public function update($id, $d)
    {
        $sql = "UPDATE san_pham
                SET MaDM = ?, MaHang = ?, TenSP = ?, Gia = ?, GiaGoc = ?,
                    SoLuongTonKho = ?, SoManh = ?, DoTuoi = ?, MoTa = ?,
                    HinhAnh = ?, TrangThai = ?
                WHERE MaSP = ?";

        return $this->db->action($sql, [
            $d['MaDM'],
            $d['MaHang'],
            $d['TenSP'],
            $d['Gia'],
            $d['GiaGoc'],
            $d['SoLuongTonKho'],
            $d['SoManh'],
            $d['DoTuoi'],
            $d['MoTa'],
            $d['HinhAnh'],
            $d['TrangThai'],
            $id,
        ]);
    }

    public function toggle($id)
    {
        return $this->db->action("UPDATE san_pham SET TrangThai = 1 - TrangThai WHERE MaSP = ?", [$id]);
    }

    public function hasOrders($id)
    {
        $count = $this->db->value("SELECT COUNT(*) FROM chi_tiet_don_hang WHERE MaSP = ?", [$id]);
        return (int)$count > 0;
    }

    public function delete($id)
    {
        return $this->db->action("DELETE FROM san_pham WHERE MaSP = ?", [$id]);
    }

    public function lowStock($limit = 5)
    {
        $sql = "SELECT *
                FROM san_pham
                WHERE SoLuongTonKho <= 10 AND TrangThai = 1
                ORDER BY SoLuongTonKho ASC
                LIMIT " . (int)$limit;

        return $this->db->getAll($sql);
    }

    public function topSelling($limit = 5)
    {
        $sql = "SELECT s.MaSP, s.TenSP, s.HinhAnh,
                       SUM(c.SoLuong) AS DaBan,
                       SUM(c.SoLuong * c.GiaBan) AS DoanhThu
                FROM chi_tiet_don_hang c
                JOIN don_hang o ON o.MaDH = c.MaDH
                JOIN san_pham s ON s.MaSP = c.MaSP
                WHERE o.TrangThai <> 'Đã hủy'
                GROUP BY s.MaSP
                ORDER BY DaBan DESC
                LIMIT " . (int)$limit;

        return $this->db->getAll($sql);
    }
}