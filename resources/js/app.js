import './bootstrap';
import ApexCharts from 'apexcharts';
import Swiper from 'swiper';
import 'swiper/css';
import 'swiper/css/pagination';
import flatpickr from 'flatpickr';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';

window.ApexCharts = ApexCharts;
window.Swiper = Swiper;
window.flatpickr = flatpickr;
window.FullCalendar = Calendar;
window.fullCalendarPlugins = [dayGridPlugin];