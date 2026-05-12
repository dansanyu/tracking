<?php

class ExpressAPI {
    protected $db;
    protected $baiduIdName = 'baiduId';
    protected $tokenV2 = 'p71qg9Oky2he%2FhCVRG3EAhxg49Go8r3%2BWPS4EB9xnxcsloPXTMXCgyy%2B9tPNo2Il';
    protected $tableName = 'baidu_fields';
    protected $cookie = 'BIDUPSID=B2B1D7EBA09DC84A3970DC6A668A63DC; PSTM=1778442128; BAIDUID=7CF321CB4D048ED9B5ABCF90B8A85B33:FG=1; BDORZ=FFFB88E999055A3F8A630C64834BD6D0; H_WISE_SIDS=63145_67722_67861_68735_69008_69160_69181_69201_69244_69228_69238_69231_69237_69296_69250_69373_69402_69396_69418_69417_69423_69444_69434_69453_69339_69348_69503_69554_69587_69569_69652_69667_69662_69760_69723_69772_69783_69708_69807_69833_69844_69916_69892_69905_69959; H_WISE_SIDS_BFESS=63145_67722_67861_68735_69008_69160_69181_69201_69244_69228_69238_69231_69237_69296_69250_69373_69402_69396_69418_69417_69423_69444_69434_69453_69339_69348_69503_69554_69587_69569_69652_69667_69662_69760_69723_69772_69783_69708_69807_69833_69844_69916_69892_69905_69959; H_PS_PSSID=63145_67722_67861_68735_69008_69160_69181_69201_69244_69228_69238_69231_69237_69296_69250_69373_69402_69396_69418_69417_69423_69444_69434_69453_69339_69348_69503_69554_69587_69569_69652_69667_69662_69760_69723_69772_69783_69708_69807_69833_69844_69916_69892_69905_69959; BAIDUID_BFESS=7CF321CB4D048ED9B5ABCF90B8A85B33:FG=1; PSINO=2; delPer=0; BA_HECTOR=8l2g240l0l2g84212ha50h8525a0251l06sd226; kleck=7659b94095109475ae014d74b4da4d47f9d3355819083433; ZFY=f1sEqvjTr7KdHbaSUycU899T5Ptlmd9j9cmjfEKfgns:C; BDRCVFR[Utbu08Uxi5m]=mk3SLVN4HKm';
    
    public function getDb(){
        try {
            // if ($this->db) {
            //     return;
            // }
            // 连接 SQLite 数据库
            $pdo = new PDO('sqlite:wuliu.db');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
            // 创建表
            $pdo->exec("CREATE TABLE IF NOT EXISTS ".$this->tableName." (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                val TEXT,
                baidu_id TEXT,
                backup_val TEXT,
                is_useful INTEGER,
                time DATETIME
            )");
        
            $this->db = $pdo;
        } catch (PDOException $e) {
            echo "数据库错误: " . $e->getMessage();
        }
    }

    public function getbaiduid(){
        $url = "https://www.baidu.com/";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true); // 获取响应头
        curl_setopt($ch, CURLOPT_NOBODY, false); // 获取响应体也行
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36");
        curl_setopt($ch, CURLOPT_HEADER, true); // 获取响应头
        $response = curl_exec($ch);
        curl_close($ch);
        
        $baiduid = '';
        // 匹配 Set-Cookie 中的 BAIDUID
        if (preg_match('/BAIDUID=([^;]+);/', $response, $matches)) {
            $baiduid = $matches[1];
        }
        
        
        // $this->upsert(['name'=>$this->baiduIdName, 'val'=>$baiduid, 'is_useful'=>$baiduid?1:2]);
        return $baiduid;
    }
    
    public function upsert($data){
        try {
             // 待插入或更新的数据
            $name =$data['name'];               // name=1
            $val = $data['val'];
            $baiduid = $data['baidu_id'];
            $backup_val = '';
            $is_useful = $data['is_useful'];
            $time = date('Y-m-d H:i:s');
            // SQLite UPSERT：name 存在则更新，否则插入
           // INSERT OR REPLACE
            $sql = "
            INSERT OR REPLACE INTO ".$this->tableName." 
            (id, name, val, baidu_id, backup_val, is_useful, time)
            VALUES (
                (SELECT id FROM ".$this->tableName." WHERE name=:name), 
                :name, :val, :baidu_id, :backup_val, :is_useful, :time
            )
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':val' => $val,
                ':baidu_id' => $baiduid,
                ':backup_val' => $backup_val,
                ':is_useful' => $is_useful,
                ':time' => $time
            ]);
        }catch (PDOException $e) {
            echo "插入或更新的数据错误: " . $e->getMessage();
        }
    }
    
    public function getValByName($name){
        // 取 UPSERT 后的一条记录
        $stmt = $this->db->prepare("SELECT * FROM ".$this->tableName." WHERE name = :name LIMIT 1");
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row)) {
            return [];
        }
        return $row;
    }
    
    public function generateKleck($length = 48) {
        // 每个字节生成两个十六进制字符，所以需要 $length/2 字节
        $bytes = random_bytes($length / 2);
        return bin2hex($bytes);
    }
    

    /**
     * 获取百度物流 token
     * 返回格式：
     * [
     *   'tokenV2' => 'xxx',
     *   'baiduid' => 'xxx'
     * ]
     */
    public function getBaiDuWuLiuToken() {
        
        $baiduId = $this->getbaiduid() ?? '7CF321CB4D048ED9B5ABCF90B8A85B33:FG=1;';
        
        $url = 'https://www.baidu.com/s?ie=utf-8&f=8&rsv_bp=1&rsv_idx=1&tn=85070231_6_hao_pg&wd=%E5%BF%AB%E9%80%92%E6%9F%A5%E8%AF%A2';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5秒超时
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/134.0.0.0 Safari/537.36',
            'Host: www.baidu.com',
            'Cookie: BIDUPSID=7CF321CB4D048ED9B5ABCF90B8A85B33; kleck=7659b940951094750d3afd0484244a346d5230d36a8234d1; BD_UPN=12314753; PSTM=' . time() . '; BAIDUID=7CF321CB4D048ED9B5ABCF90B8A85B33:FG=1;',
            
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language: zh-CN,zh;q=0.9',
            'Connection: keep-alive',
            'Sec-Fetch-Dest: document',
            'Sec-Fetch-Mode: navigate',
            'Sec-Fetch-Site: none',
            'Sec-Fetch-User: ?1',
            'Upgrade-Insecure-Requests: 1',
            'sec-ch-ua: "Chromium";v="134", "Not:A-Brand";v="24", "Google Chrome";v="134"',
            'sec-ch-ua-mobile: ?0',
            'sec-ch-ua-platform: "Windows"'
        ]);
        curl_setopt($ch, CURLOPT_ENCODING, '');  // 空字符串表示自动解压所有压缩方式

        $response = curl_exec($ch);
        curl_close($ch);
        var_dump($response);exit();
        
        // 初始化返回数组
        $res = ['val' => '', 'baidu_id' => ''];
        if ($response !== false) {
            // 正则匹配 tokenV2
            if (preg_match('/tokenV2=(.*?)"/', $response, $matches)) {
                $res['val'] = $matches[1];
            }

            // 正则匹配 baiduid
            if (preg_match('/"baiduid":\s*"(.*?)"/', $response, $matches)) {
                $res['baidu_id'] = $matches[1];
            }
        }
        $res['name'] = $this->tokenV2;
        $res['is_useful'] = $res['val']?1:2;
        $this->upsert($res);
        
        return $res;
    }

    /**
     * 查询快递信息（通用百度接口）
     * @param string $code 快递单号
     * @param string $company 快递公司
     */
    public function getztByBaiDu($code, $company = 'zhongtong') {
        
        
        // $tokenData = [];
        // 先从数据库取
        // $tokenData = $this->getValByName($this->tokenV2);
        // if (empty($tokenData) || !$tokenData['val'] || 1==1){
        //     $tokenData = $this->getBaiDuWuLiuToken();
        // }
        // var_dump($tokenData);exit();
        // $tokenData['baidu_id'] = 'B2B1D7EBA09DC84A3970DC6A668A63DC';
        
        // // 如果 token 或 baiduid 获取失败，使用默认值（可避免接口报错）
        // if (empty($tokenData['tokenV2']) || empty($tokenData['baiduid'])) {
        //     $tokenData['tokenV2'] = 'kk2q2XXPVGIqU%2Fq%2BshQfLMvEqIX1wpUezrG%2FCn%2FlaK4jokO1%2BWYFrYp01Py%2BtSTV';
        //     $tokenData['baiduid'] = 'kk2q2XXPVGIqU%2Fq%2BshQfLMvEqIX1wpUezrG%2FCn%2FlaK4jokO1%2BWYFrYp01Py%2BtSTV';
        // }

        $url = 'https://alayn.baidu.com/express/appdetail/get_detail?qid=adaef5e400054375&query_from_srcid=51151&tokenV2='
            . $this->tokenV2
            . '&appid=4001&nu=' . urlencode($code) . '&com=' . urlencode($company);
        //$url = 'https://alayn.baidu.com/express/appdetail/get_detail?query_from_srcid=51151&tokenV2=p71qg9Oky2he%2FhCVRG3EAhxg49Go8r3%2BWPS4EB9xnxcsloPXTMXCgyy%2B9tPNo2Il&appid=4001&nu=73707904327366&com=zhongtong';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/64.0.3282.140 Safari/537.36 Edge/17.17134',
            'Host: alayn.baidu.com',
            'Cookie: '.$this->cookie
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                "code" => 500,
                "wuliu_code" => $code,
                "com" => $company,
                "msg" => "请求百度接口失败",
                "data" => []
            ];
        }

        $data = json_decode($response, true);

        if (!empty($data) && isset($data['status']) && $data['status'] == '0' && !empty($data['data']['context'])) {
            // $rdata = array_reverse($data['data']['context']); // 最新物流在前
            $rdata = $data['data']['context'];
            $list = [];
            foreach ($rdata as $val) {
                $list[] = [
                    "AcceptStation" => $val["desc"],
                    "AcceptTime" => date("Y-m-d H:i:s", $val["time"])
                ];
            }

            return [
                "code" => 200,
                "wuliu_code" => $code,
                "com" => $company,
                "msg" => $data['msg'] ?? '查询成功',
                "data" => $list
            ];
        }

        return [
            "code" => 300,
            "wuliu_code" => $code,
            "com" => $company,
            "msg" => $data['msg'] ?? '未查询到物流信息',
            "data" => []
        ];
    }
    
}

// ---------------- API 接口入口 ----------------
$express = new ExpressAPI();
$express->getDb();

$code = $_GET['code'] ?? '';
$company = $_GET['company'] ?? '';

if (!$code || !$company) {
    echo json_encode(['code' => 400, 'msg' => '缺少参数: code 或 company', 'data' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = $express->getztByBaiDu($code, $company);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
