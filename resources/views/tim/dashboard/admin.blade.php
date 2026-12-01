@extends('layouts.tim')
@php($dashboardPeran = 'admin')
@section('title', 'Dashboard Admin — Wevsnap')
@section('content')
<x-tim.dashboard peran="admin" :stats="$stats ?? []" :proyek="$proyek ?? []" :fokus="$fokus ?? []" :events="$jadwal ?? []" />
@endsection
