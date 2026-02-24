<?php
// Программа сортирует файл-словарь ru.dic. Также создает файл с маркерами, ускоряющими поиск в файле-словаре

mb_internal_encoding("utf-8");
$internal_enc = mb_internal_encoding();
mb_regex_encoding($internal_enc);


if(!defined('flag_perfom_working') || (flag_perfom_working != '1')){
    die('Эту программу нельзя запускать непосредственно. Access forbidden.');
}

// Функция сортирует словарь и создает маркеры для ускорения доступа
function DIC_sort($ru_dic_FILE_NAME_saved, $ru_dic_FILE_NAME, $ru_dic_FILE_marks, $ru_dic_marks_levels_Arr, $ru_alfabet, $internal_enc, $JS_manage_mes){ // 2. Сортировка словаря

    $dic_Arr = file($ru_dic_FILE_NAME_saved); // Массив всех слов из русского словаря


$dic_Arr = array_map(function ($el){
    $el_Arr = explode('/', $el);
    if(sizeof($el_Arr) > 1){
        return mb_strtolower($el_Arr[0]) . '/'. $el_Arr[1];
    }else{
        return mb_strtolower($el);
    }
}, $dic_Arr);

sort($dic_Arr);

// Ненужное
/*$LEN_dic_Arr = array_map(function ($el) {
//    $el = trim($el);
    return strlen($el). "\n";
}, $dic_Arr);*/
//file_put_contents(__DIR__ . '/1.txt', implode("", $LEN_dic_Arr));



file_put_contents($ru_dic_FILE_NAME, implode("", $dic_Arr));

// *************    КОНТРОЛЬ ОШИБОК    (Начало)*****************************************
         if((error_get_last() != '') || (is_array(error_get_last()) && (error_get_last() != array()) )){
             print_r(error_get_last());
             $mess = 'Error|Произошла ошибка при сортировке файла '. $ru_dic_FILE_NAME_saved. '. ';
             file_put_contents(PATH_FILE_NAMES_ERROR, $mess. PHP_EOL. implode(', ', error_get_last()) .' '. date("d.m.Y"). PHP_EOL , FILE_APPEND);
             die('<p class="error_mes">'. $mess .'</p>'. $JS_manage_mes);
         }
// *************    /КОНТРОЛЬ ОШИБОК    (Конец)*****************************************

// Если ошибок при сортировке не было

echo '<p>1. Файл-словарь '. $ru_dic_FILE_NAME . ' успешно отсортирован.</p>';


// 4. Создаем маркеры, ускоряющие поиск в файле-словаре ru.dic
$markers_Arr = array();
$markers_Arr[0] = 'ДваПервыеСимволаСловаИзФайла_ru.dic : НомерНачальнойСтроки - НомерКонечнойстроки : ЧислоСтрокВ_Диапазоне : НачальнаяПозиция - КонечнаяПозиция';
$len_end = 0; $len_begin = 0; $marker = ''; $i0 = 0;

// Букв-разделители русского алфавита на 3 части. Они - для того, что бы снизить число слов из словаря, среди которых будет производиться поиск искомых слов
$mark_letter1 = $ru_dic_marks_levels_Arr[0]; // Например, "к"
$mark_letter2 = mb_substr($ru_alfabet, mb_strpos($ru_alfabet, $mark_letter1)+1, 1, $internal_enc); // Например, "л" (СЛЕДУЮЩАЯ буква)
$mark_letter3 = $ru_dic_marks_levels_Arr[1]; // Например, "т"

for($i=0; $i < sizeof($dic_Arr); $i++){
    $dic_str = mb_strtolower($dic_Arr[$i], $internal_enc);

    $letter_1 = mb_substr($dic_str, 0, 1, $internal_enc); // Первая буква
    $letter_2 = mb_substr($dic_str, 1, 1, $internal_enc);

    if($letter_2 <= $mark_letter1){
        if(!key_exists($letter_1. $mark_letter1, $markers_Arr)  ){
            $i0 = $i;
            $len_begin = $len_end;
            $marker = $letter_1. $mark_letter1;
        }
    }elseif ($letter_2 > $mark_letter1 && $letter_2 <= $mark_letter3){
        if(!key_exists($letter_1. $mark_letter2, $markers_Arr)  ){
            $i0 = $i;
            $len_begin = $len_end;
            $marker = $letter_1. $mark_letter2;
        }
    }else{
        if(!key_exists($letter_1. $mark_letter3, $markers_Arr)  ){
            $i0 = $i;
            $len_begin = $len_end;
            $marker = $letter_1. $mark_letter3;
        }
    }

    $len_end += strlen($dic_str);

    $markers_Arr[$marker] = $marker. ':'. $i0. '-'. $i. ':'. ($i-$i0+1). ':'. $len_begin.'-'. $len_end;

}
file_put_contents($ru_dic_FILE_marks, implode("\n", $markers_Arr));

// *************    КОНТРОЛЬ ОШИБОК    (Начало)*****************************************
         if((error_get_last() != '') || (is_array(error_get_last()) && (error_get_last() != array()) )){
             print_r(error_get_last());
             $mess = 'Error|Произошла ошибка при сортировке файла '. $ru_dic_FILE_NAME_saved. '. ';
             file_put_contents(PATH_FILE_NAMES_ERROR, $mess. PHP_EOL. implode(', ', error_get_last()) .' '. date("d.m.Y"). PHP_EOL , FILE_APPEND);
             die('<p class="error_mes">'. $mess .'</p>'. $JS_manage_mes);
         }
// *************    /КОНТРОЛЬ ОШИБОК    (Конец)*****************************************

// Если ошибок при создании маркеров не было
echo '<p>2. Файл с маркерами, ускоряющими поиск в файле-словаре, успешно создан.</p>';

}









