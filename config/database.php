<?php
class Database
{
    private const HOST = 'localhost';
    private const USERNAME = 'root';
    private const PASSWORD = '';
    private const DBNAME = 'bht_bookstore';

    /**
     * Tạo kết nối với CSDL
     */
    private static function Connect()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // bật chế độ báo lỗi
        $connect = new mysqli(self::HOST, self::USERNAME, self::PASSWORD, self::DBNAME);
        $connect->set_charset('utf8mb4');
        return $connect;
    }

    /**
     * Sử dụng cho câu truy vấn SELECT
     */
    public static function GetData($query, $format = [])
    {
        if (is_array($format)) {
            $connect = self::Connect();
            $resQuery = $connect->query($query);
            $arr = [];

            if ($resQuery && $resQuery->num_rows > 0) {
                while ($row = $resQuery->fetch_assoc()) {
                    $arr[] = $row;
                }

                // Trả về một giá trị theo key hoặc index
                if (isset($format['cell'])) {
                    $formatRow = $format['row'] ?? 0;
                    $formatKey = is_numeric($format['cell'])
                        ? array_keys($arr[$formatRow])[$format['cell']]
                        : $format['cell'];
                    $connect->close();
                    return $arr[$formatRow][$formatKey] ?? null;
                }

                // Trả về một dòng dữ liệu tại index
                if (isset($format['row'])) {
                    $connect->close();
                    return $arr[$format['row']];
                }
            }
            $connect->close();
            return $arr;
        }
        return [];
    }

    /**
     * Sử dụng cho câu truy vấn SELECT có tính năng phân trang
     */
    public static function GetDataWithPagination($query, $offset = 10, $page = 1)
    {
        $countAll = self::GetData('SELECT count(*) FROM categories', ['cell' => 0]);

        $start = ($page - 1) * $offset;
        $data = self::GetData($query . " LIMIT $start, $offset");
        $end = $start + count($data);
        return [
            'data'        => $data,
            'start'       => $start + 1,
            'end'         => $end,
            'countAll'    => $countAll,
            'page_number' => ceil($countAll / $offset),
        ];
    }

    /**
     * Dùng cho truy vấn INSERT, UPDATE, DELETE (thường)
     */
    public static function NonQuery($query)
    {
        $connect = self::Connect();
        try {
            $result = $connect->query($query);
            $affected = $connect->affected_rows;
        } finally {
            $connect->close();
        }
        return $affected;
    }

    /**
     * Dùng cho INSERT mà muốn tự động UPDATE nếu trùng khóa
     * Ví dụ: carts (ISBN + Username) trùng thì cộng dồn số lượng
     */
    public static function InsertOrUpdateCart($isbn, $username, $amount, $price)
    {
        $isbn     = addslashes($isbn);
        $username = addslashes($username);
        $amount   = (int)$amount;
        $price    = (float)$price;

        $sql = "
        INSERT INTO carts (ISBN, Username, Amount, Price)
        VALUES ('$isbn', '$username', $amount, $price)
        ON DUPLICATE KEY UPDATE 
            Amount = Amount + VALUES(Amount),
            Price  = VALUES(Price)";

        return self::NonQuery($sql);
    }
}
