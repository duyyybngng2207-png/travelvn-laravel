{{-- $footer_posts / $footer_countries do view composer nạp sẵn (app/Providers/AppServiceProvider.php) --}}
<footer class="footer">
    <div class="container">
        <div class="row">

            <!-- Footer Column -->
            <div class="col-lg-3 footer_column">
                <div class="footer_col">
                    <div class="footer_content footer_about">
                        <div class="logo_container footer_logo">
                            <div class="logo"><a href="{{ url('/') }}"><img src="{{ asset('images/logo.png') }}" alt="">travelix</a></div>
                        </div>
                        <p class="footer_about_text">Thank you for placing your trust in us. We created this website to provide a simple, efficient, and reliable booking experience, helping you enjoy memorable trips at the best possible prices. We would greatly appreciate it if you could leave a positive review or feedback, as this helps us continue delivering the highest quality service.</p>
                        <!-- <ul class="footer_social_list">
                            <li class="footer_social_item"><a href="#"><i class="fa fa-pinterest"></i></a></li>
                            <li class="footer_social_item"><a href="#"><i class="fa fa-facebook-f"></i></a></li>
                            <li class="footer_social_item"><a href="#"><i class="fa fa-twitter"></i></a></li>
                            <li class="footer_social_item"><a href="#"><i class="fa fa-dribbble"></i></a></li>
                            <li class="footer_social_item"><a href="#"><i class="fa fa-behance"></i></a></li>
                        </ul> -->
                    </div>
                </div>
            </div>

            <!-- Footer Column -->
            <div class="col-lg-3 footer_column">
                <div class="footer_col">
                    <div class="footer_title">blog posts</div>
                    <div class="footer_content footer_blog">
                        @if ($footer_posts->isEmpty())
                            <p class="footer_about_text">There are no posts yet.</p>
                        @endif
                        @foreach ($footer_posts as $fp)
                            @php
                                $fp_image = upload_url('posts', $fp->image, 'images/footer_blog_1.jpg');
                                $fp_link = post_url($fp);
                            @endphp
                            <div class="footer_blog_item clearfix">
                                <div class="footer_blog_image"><a href="{{ $fp_link }}"><img src="{{ $fp_image }}" alt=""></a></div>
                                <div class="footer_blog_content">
                                    <div class="footer_blog_title"><a href="{{ $fp_link }}">{{ $fp->title }}</a></div>
                                    <div class="footer_blog_date">{{ date('d/m/Y', strtotime($fp->created_at)) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Footer Column -->
            <div class="col-lg-3 footer_column">
                <div class="footer_col">
                    <div class="footer_title">countries</div>
                    <div class="footer_content footer_tags">
                        <ul class="tags_list clearfix">
                            @foreach ($footer_countries as $fc)
                                <li class="tag_item"><a href="{{ country_url($fc) }}">{{ $fc->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Footer Column -->
            <div class="col-lg-3 footer_column">
                <div class="footer_col">
                    <div class="footer_title">contact info</div>
                    <div class="footer_content footer_contact">
                        <ul class="contact_info_list">
                            <li class="contact_info_item d-flex flex-row">
                                <div><div class="contact_info_icon"><img src="{{ asset('images/placeholder.svg') }}" alt=""></div></div>
                                <div class="contact_info_text"></div>
                            </li>
                            <li class="contact_info_item d-flex flex-row">
                                <div><div class="contact_info_icon"><img src="{{ asset('images/phone-call.svg') }}" alt=""></div></div>
                                <div class="contact_info_text">0329452922</div>
                            </li>
                            <li class="contact_info_item d-flex flex-row">
                                <div><div class="contact_info_icon"><img src="{{ asset('images/message.svg') }}" alt=""></div></div>
                                <div class="contact_info_text"><a href="mailto:contactme@gmail.com?Subject=Hello" target="_top">duyyybngng2207@gmail.com</a></div>
                            </li>
                            <li class="contact_info_item d-flex flex-row">
                                <div><div class="contact_info_icon"><img src="{{ asset('images/planet-earth.svg') }}" alt=""></div></div>
                                <div class="contact_info_text"><a href="https://colorlib.com">www.colorlib.com</a></div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</footer>

<!-- Copyright -->

<div class="copyright">
    <div class="container">
        <div class="row">
            <div class="col-lg-3 order-lg-1 order-2  ">
                <div class="copyright_content d-flex flex-row align-items-center">
                    <div><!-- Link back to Colorlib can't be removed. Template is licensed under CC BY 3.0. -->
Copyright &copy;<script>document.write(new Date().getFullYear());</script> All rights reserved | This template is made with <i class="fa fa-heart-o" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a>
<!-- Link back to Colorlib can't be removed. Template is licensed under CC BY 3.0. --></div>
                </div>
            </div>
            <div class="col-lg-9 order-lg-2 order-1">
                <div class="footer_nav_container d-flex flex-row align-items-center justify-content-lg-end">
                    <div class="footer_nav">
                        <ul class="footer_nav_list">
                            <li class="footer_nav_item"><a href="{{ url('/') }}">home</a></li>
                            <li class="footer_nav_item"><a href="{{ url('about') }}">about us</a></li>
                            <li class="footer_nav_item"><a href="{{ url('/') }}/#offers">offers</a></li>
                            <li class="footer_nav_item"><a href="{{ url('news') }}">news</a></li>
                            <li class="footer_nav_item"><a href="{{ url('contact') }}">contact</a></li>
                            <li class="footer_nav_item"><a href="{{ url('compare') }}" class="compare_nav_link">compare</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</div>

<script src="{{ asset('js/jquery-3.2.1.min.js') }}"></script>
<script src="{{ asset('styles/bootstrap4/popper.js') }}"></script>
<script src="{{ asset('styles/bootstrap4/bootstrap.min.js') }}"></script>
<script src="{{ asset('plugins/OwlCarousel2-2.2.1/owl.carousel.js') }}"></script>
<script src="{{ asset('plugins/easing/easing.js') }}"></script>
{{-- js/site.js ghép BASE_URL + 'search/suggest' nên BASE_URL phải có dấu / ở cuối --}}
<script>var BASE_URL = '{{ url('/') }}/';</script>
{{-- JS riêng của trang: controller truyền $page_js --}}
@foreach ($page_js ?? ['js/custom.js'] as $js)
<script src="{{ asset($js) }}"></script>
@endforeach
<script src="{{ asset('js/site.js') }}"></script>
{{-- Nút "Compare" + số khách sạn đang chọn trên menu (mọi trang) --}}
<script src="{{ asset('js/compare.js') }}?v={{ @filemtime(public_path('js/compare.js')) }}"></script>
{{-- Chatbot gợi ý khách sạn (mọi trang) --}}
<script src="{{ asset('js/chatbot.js') }}?v={{ @filemtime(public_path('js/chatbot.js')) }}"></script>
</body>

</html>