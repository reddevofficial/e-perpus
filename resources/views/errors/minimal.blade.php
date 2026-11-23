@extends('errors.layout', ['status' => ($exception ?? null)?->getStatusCode() ?? 500, 'icon' => 'alert'])
