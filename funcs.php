<?php

function load_data($file_name) {
	if(!file_exists($file_name)) {
        return false;
    }

    $json_data = file_get_contents($file_name);

	return json_decode($json_data, true);
}

function scoredump($input, $qna) {
	$norm = normalize($input);
	for($i = 0; $i < count($qna); $i++) {
		echo $input." <> ".$qna[$i]["input"]."\t".match_score($norm, normalize($qna[$i]["input"]))."\n";
	}
}

// Huruf kecil, hilangkan tanda baca, rapikan spasi (spasi TIDAK dihapus).
function normalize($input) {
	$clean = mb_strtolower(trim($input), "UTF-8");
	$clean = preg_replace("/[^\p{L}\p{N}\s]/u", "", $clean);
	$clean = preg_replace("/\s+/u", " ", $clean);
	return trim($clean);
}

// Kata umum yang tidak boleh jadi satu-satunya alasan dua kalimat dianggap cocok.
function stopwords() {
	return ["apa", "itu", "ini", "yang", "di", "ke", "dan", "aku", "kamu",
	        "saya", "nih", "dong", "sih", "ya", "deh", "untuk", "pakai", "bisa", "atau"];
}

// Skor 0-100, atau 0 jika tidak ada kata kunci yang sama dan bukan typo.
function match_score($a, $b) {
	if($a === "" || $b === "") return 0;

	similar_text($a, $b, $charscore);

	$ta = array_unique(explode(" ", $a));
	$tb = array_unique(explode(" ", $b));
	$common = array_intersect($ta, $tb);
	$dice = 2 * count($common) / (count($ta) + count($tb)) * 100;

	$keywords = array_diff($common, stopwords());

	// Harus berbagi minimal satu kata kunci, atau sangat mirip (typo).
	if(count($keywords) === 0 && $charscore < 80) {
		return 0;
	}

	return 0.5 * $dice + 0.5 * $charscore;
}

function fallback_responses() {
	return [
		"Maaf, aku belum paham maksudmu. Coba tanya dengan kata lain ya.",
		"Hmm, aku belum punya jawaban untuk itu.",
		"Aku masih belajar, pertanyaan itu belum ada di datanya.",
		"Maaf, aku kurang mengerti. Bisa diulang dengan kalimat lain?",
		"Belum bisa jawab yang itu. Coba tanya soal vibe coding atau sekadar sapa aku.",
		"Wah, itu di luar kemampuanku saat ini."
	];
}

function get_response($input, $qna, $threshold = 50) {
	$idxmax = -1;
	$scoremax = 0;
	$normalizedInput = normalize($input);

	for ($i = 0; $i < count($qna); $i++) {
		$pattern = isset($qna[$i]["input"]) ? $qna[$i]["input"] : "";
		$score = match_score($normalizedInput, normalize($pattern));
		if ($score > $scoremax) {
			$idxmax = $i;
			$scoremax = $score;
		}
	}

	if($idxmax < 0 || $scoremax < $threshold) {
		$responses = fallback_responses();
	} else {
		$responses = $qna[$idxmax]["response"];
	}

	return $responses[random_int(0, count($responses) - 1)];
}