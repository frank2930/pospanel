<?php

require_once dirname(__DIR__, 2) . '/api/models/connection.php';

class CurlController{

    static public function request($url,$method,$fields){

        $curl = curl_init();

        $headers = array();
        $apiKey  = Connection::apikey();

        if(!empty($apiKey)){
            $headers[] = 'Authorization: '.$apiKey;
        }

        curl_setopt_array($curl, array(
            CURLOPT_URL => 'http://api.pos.com/'.$url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $fields,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FORBID_REUSE => false,
            CURLOPT_FRESH_CONNECT => false
        ));

        $response = curl_exec($curl);

        if($response === false){
            $error = curl_error($curl);
            curl_close($curl);

            return (object) array(
                'status'  => 500,
                'results' => 'Curl error: '.$error
            );
        }

        curl_close($curl);
        // return json_decode($response);
        
        // Quitar BOM y espacios extra
        $response = ltrim($response, "\xEF\xBB\xBF");
        $response = trim($response);

        // Si queda algún warning incrustado, detectarlo
        $decoded = json_decode($response);

        if(json_last_error() !== JSON_ERROR_NONE){
            return (object) array(
                'status'   => $httpStatus ?: 500,
                'results'  => 'JSON decode error: '.json_last_error_msg(),
                'response' => $response
            );
        }

        if(!isset($decoded->status) && $httpStatus){
            $decoded->status = $httpStatus;
        }

        return $decoded;

    }

    static public function chatGPT($content,$token,$org){
        $curl = curl_init();

        curl_setopt_array($curl, array(
          CURLOPT_URL => 'https://api.openai.com/v1/chat/completions',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS => '{
            "model": "gpt-4-0613",
            "messages":[{"role": "user", "content": "'.$content.'"}]
        }',
          CURLOPT_HTTPHEADER => array(
            'Authorization: Bearer '.$token,
            'OpenAI-Organization: '.$org,
            'Content-Type: application/json'
          ),
        ));

        $response = curl_exec($curl);

        if($response === false){
            $error = curl_error($curl);
            curl_close($curl);
            return 'Curl error: '.$error;
        }

        curl_close($curl);
        $response = json_decode($response);
        return $response->choices[0]->message->content;
    }
}