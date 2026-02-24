<?php
// Программа (функция) для искомого (ключевого) слова дает всевозможные его формы (путем вариации окончаний), исходя из правил русского языка. На основе файла ru.aff
error_reporting(E_ALL);

mb_internal_encoding("UTF-8");
$internal_enc = mb_internal_encoding();
mb_regex_encoding("utf-8");

if(!defined('flag_perfom_working') || (flag_perfom_working != '1')) {
    header('Content-type: text/html; charset=utf-8');
    die('Эту программу нельзя запускать непосредственно. Access forbidden.');
}


// 6. Для каждого искомого слова из массива кл. слов запускаем процедуру поиска близких слов (с разными окончаниями)
/*$words_to_find_Arr = array();
for($j=0; $j < sizeof($str_Arr); $j++){
     $rez_Arr = check_WORD_in_DIC($ru_aff_Arr, $ALL_words, $internal_enc, $str_Arr[$j]);
     $words_to_find_Arr = array_merge($words_to_find_Arr, $rez_Arr);
}*/
//check_WORD_in_DIC($ru_aff_Arr, $ALL_words, $internal_enc, 'делали');
//  долю


/**********     ФУНКЦИИ PHP     **************************/

function check_WORD_in_DIC($ru_aff_Arr, $ALL_words, $ru_alfabet, $ru_dic_marks_levels_Arr, $internal_enc, $word, $ru_dic_FILE_marks){

$t0 = microtime(true);

set_time_limit(40); // С этого момента скрипт будет выполняться не более указанного количества секунд (каждая итерация цикла)


$word = mb_strtolower($word, $internal_enc);

$finded_Arr = array();
$max_len = 0;

// 1. Анализируем каждое окончание: содержится ли оно в конце слова?
for($i=0; $i < sizeof($ru_aff_Arr); $i++){

    if(isset($ru_aff_Arr[$i][3])){ // Если содержится, то добавляем это окончание в массив
        if(preg_match('|'. $ru_aff_Arr[$i][3]. '$|' , $word) != false){
            $finded_Arr[$i] = $ru_aff_Arr[$i];
            $finded_Arr[$i][5] = mb_strlen($ru_aff_Arr[$i][3], $internal_enc);
            if($finded_Arr[$i][5] > $max_len){
                $max_len = $finded_Arr[$i][5]; // Возможно, это не нужно +++
            }

        }elseif(isset($ru_aff_Arr[$i][4])){ // Если не содержится, тогда, может, есть окончание из следующего столбца?
            if(preg_match('|'. $ru_aff_Arr[$i][4]. '$|' , $word) != false){
                $finded_Arr[$i] = $ru_aff_Arr[$i];
                $finded_Arr[$i][5] = mb_strlen($ru_aff_Arr[$i][4], $internal_enc);
                if($finded_Arr[$i][5] > $max_len){
                    $max_len = $finded_Arr[$i][5]; // Возможно, это не нужно +++
                }

            }
        }

    }
}


/* ТАК ГОРАЗДО БЫСТРЕЕ, НО НЕКОТОРЫЕ СЛОВА НЕ ОБНАРУЖИВАЮТСЯ
$finded_Arr = array_filter($finded_Arr, function ($el) use ($max_len, $internal_enc){
    return $el[5] === $max_len; // Оставляем только такие окончания, которые имеют максимальную длину
});*/

$finded_Arr = array_values($finded_Arr);

$finded_Arr1 = array($word);

// 2. По массиву всех окончаний, к-рые могут содержаться в слове
for($i=0; $i < sizeof($finded_Arr); $i++){
    if($finded_Arr[$i][2] === '0'){
        $replacement = '';
    }else{
        $replacement = $finded_Arr[$i][2];
    }

    $tmp = preg_replace('|'. $finded_Arr[$i][3]. '$|', $replacement, $word); // Заменяем фактическое окончание на окончание начальной формы


    if(preg_match('|'. $finded_Arr[$i][4]. '$|' , $tmp) != false){
        $finded_Arr1[] = $tmp;

        if($finded_Arr[$i][2] === '0'){
            $finded_Arr1[] = $tmp. $finded_Arr[$i][3]; // Добавляем фактическое окончание
        }
    }
}
$finded_Arr1 = array_values(array_unique($finded_Arr1));


$markers_Arr =  array_map(function ($elem) use ($ru_dic_FILE_marks){
        return str_getcsv($elem, ':');
    }, file($ru_dic_FILE_marks));

unset($markers_Arr[0], $markers_Arr[1]);

$word_DIC_suff_Arr = array(); // Массив слов, к-рые в начальной форме

$letter_1 = mb_substr($finded_Arr1[0], 0, 1, $internal_enc);
$letter_2 = mb_substr($finded_Arr1[0], 1, 1, $internal_enc);


// Букв-разделители русского алфавита на 3 части. Они - для того, что бы снизить число слов из словаря, среди которых будет производиться поиск искомых слов
/*****      ПРОДУБЛИРОВАНО ИЗ  keywords_FINDER.php    ********/
$mark_letter1 = $ru_dic_marks_levels_Arr[0]; // Например, "к"
$mark_letter2 = mb_substr($ru_alfabet, mb_strpos($ru_alfabet, $mark_letter1)+1, 1, $internal_enc); // Например, "л" (СЛЕДУЮЩАЯ буква)
$mark_letter3 = $ru_dic_marks_levels_Arr[1]; // Например, "т"

$positions = '';
for($i=2; $i < sizeof($markers_Arr); $i++){ // Ищем подходящий маркер в файле с маркерами

    if($letter_1 !== mb_substr($markers_Arr[$i][0], 0, 1, $internal_enc)){
        continue;
    }

/*    if($letter_2 <= "п"){
        $positions = $markers_Arr[$i][3];
    }else{
        $positions = $markers_Arr[$i+1][3];
    }*/

    if($letter_2 <= $mark_letter1){
        $positions = $markers_Arr[$i][3];
    }elseif ($letter_2 > $mark_letter1 && $letter_2 <= $mark_letter3){
        $positions = $markers_Arr[$i+1][3];
    }else{
        $positions = $markers_Arr[$i+2][3];
    }

    break; // Если дошли досюда, прерываем цикл. Т.к. раз если 1-я буква слова совпала с 1-й буквой маркера, то 2-я буква будет обязательно найдена. Т.к. она будет находиться в одном из 3-х диапазонов. Поэтому остальные элементы массива маркеров не нужны для этого слова
}

    $positions_Arr = explode('-', $positions);
// Из всего словаря выбираем только те слова, к-рые начинаются с 1-й буквы, а 2-я буква либо не превышает "п" (или, наоборот, превышает "п")
    $ALL_words = substr($ALL_words, $positions_Arr[0], $positions_Arr[1] - $positions_Arr[0]);


// 3. Проверяем каждое из найденных слов: содержится ли оно в словаре ru.dic ? Т.е. проверяем, в начальной ли оно форме (если содержится).
for($i=0; $i < sizeof($finded_Arr1); $i++){

    if(preg_match('|(\s'. $finded_Arr1[$i]. '/?[^\sабвгдеёжзийклмнопрстуфхцчшщъыьэюя a-z]*?\s)|', $ALL_words, $matches) > 0){
        $word_DIC_suff_Arr[] = $matches[1];
    }
}

// 4. Бывают искомые слова, которых нет в словаре. Например, слово "иван". Такие слова НЕ вошли в массив $word_DIC_suff_Arr. Поэтому, для надежности, нужно добавить искомое слово (то самое, к-рое пришло от клиента) СНОВА
$word_DIC_suff_Arr[] = $word; // Если оно в массиве уже есть, что ниже оно останется только в единственном числе

$word_DIC_suff_Arr = array_values($word_DIC_suff_Arr);
$word_DIC_suff_Arr = array_unique($word_DIC_suff_Arr);


// 5. Теперь каждое слово в начальной форме нужно просклонять по разным окончаниям, в зависимости от суффикса из файла ru.dic
$words_to_find_Arr = array(); // Выходной массив слов для последующего поиска среди метафонов (с учетом разных окончаний)
/*   Там будет что-то вроде:
        Array
        (
            [0] => сумма
            [1] => суммы
            [2] => сумму
            [3] => суммой
            [4] => суммою
            [5] => сумме
            [6] => сумм
            [7] => суммами
            [8] => суммам
            [9] => суммах
        )
*/
// 5. По каждому слово-суффиксу (например: сумма/I )
    for($i=0; $i < sizeof($word_DIC_suff_Arr); $i++){

        $pos = strpos($word_DIC_suff_Arr[$i], '/');
        if($pos !== false){
            $DIS_suf = trim(substr($word_DIC_suff_Arr[$i], strpos($word_DIC_suff_Arr[$i], '/') + 1)); // Суффикс БЕЗ слова из файла ru.dic
            $DIC_word = trim(substr($word_DIC_suff_Arr[$i], 0, strpos($word_DIC_suff_Arr[$i], '/'))); // Слово БЕЗ суффикса из файла ru.dic
        }else{
            $DIS_suf = '';
            $DIC_word = trim($word_DIC_suff_Arr[$i]);
        }


// Вначале в этот массив добавляем само слово в начальной форме (именительный падеж существительного, неопределенная форма глагола и т.п.)
$words_to_find_Arr[] = $DIC_word;

        $suf_Arr = array_filter($ru_aff_Arr, function ($el) use ($DIS_suf) { // Для конкретного слова берем все строки из файла ru.aff, только с суффиксом $DIS_suf
            if(isset($el[1]) && sizeof($el) > 4){
// Если в совокупности суффиксов из файла ru.dic (например, BLMP) есть хотя бы один суффикс из файла ru.aff (например, B)
                return strpos($DIS_suf, $el[1]) !== false;
            }else{
                return null;
            }
        });
        $suf_Arr = array_values($suf_Arr);

        for($j=0; $j < sizeof($suf_Arr); $j++){ // По каждой строчке из файла ru.aff, содержащей суффикс $DIS_suf

            if(preg_match('|'. $suf_Arr[$j][4]. '$|', $DIC_word)){
                if($suf_Arr[$j][2] === '0'){
                    $removed = '';
                }else{
                    $removed = $suf_Arr[$j][2];
                }

                if($suf_Arr[$j][3] === '0'){
                    $replacement = '';
                }else{
                    $replacement = $suf_Arr[$j][3];
                }

                $tmp = preg_replace('|'. $removed. '$|', $replacement, $DIC_word);
                $words_to_find_Arr[] = $tmp;
            }
        }
    }

return array_unique($words_to_find_Arr);
}
