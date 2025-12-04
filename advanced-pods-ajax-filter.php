<?php
/**
 * Plugin Name: Advanced Pods AJAX Filter V5
 * Description: Filtro avançado para imóveis com Sticky Bar e Modal.
 * Version: 5.0.0
 * Author: Jules
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class Advanced_Pods_Filter {

    public function __construct() {
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_shortcode( 'advanced_pods_filter', array( $this, 'render_filter' ) );
        add_action( 'wp_ajax_get_neighborhoods', array( $this, 'ajax_get_neighborhoods' ) );
        add_action( 'wp_ajax_nopriv_get_neighborhoods', array( $this, 'ajax_get_neighborhoods' ) );
    }

    public function enqueue_assets() {
        // Enqueue Select2
        wp_enqueue_style( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css' );
        wp_enqueue_script( 'select2', 'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js', array('jquery'), '4.1.0', true );

        // Enqueue noUiSlider
        wp_enqueue_style( 'nouislider', 'https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.0/nouislider.min.css' );
        wp_enqueue_script( 'nouislider', 'https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.0/nouislider.min.js', array(), '15.7.0', true );

        // Enqueue Custom Assets
        wp_enqueue_style( 'apaf-style', plugin_dir_url( __FILE__ ) . 'assets/css/style.css', array(), '5.0.0' );
        wp_enqueue_script( 'apaf-script', plugin_dir_url( __FILE__ ) . 'assets/js/script.js', array('jquery', 'select2', 'nouislider'), '5.0.0', true );

        wp_localize_script( 'apaf-script', 'apaf_ajax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'apaf_nonce' )
        ));
    }

    public function render_filter( $atts ) {
        ob_start();
        ?>
        <div class="apaf-wrapper">
            <!-- UI PART A: THE STICKY BAR -->
            <div class="apaf-sticky-bar">
                <div class="apaf-toggle-type">
                    <input type="radio" name="apaf_type" id="apaf_buy" value="comprar" checked>
                    <label for="apaf_buy">Comprar</label>
                    <input type="radio" name="apaf_type" id="apaf_rent" value="alugar">
                    <label for="apaf_rent">Alugar</label>
                    <div class="apaf-toggle-slider"></div>
                </div>

                <div class="apaf-city-wrapper">
                    <select id="apaf-city-select" name="apaf_city" style="width: 100%;">
                        <option value="">Selecione a Cidade</option>
                        <option value="city1">Cidade 1</option>
                        <option value="city2">Cidade 2</option>
                    </select>
                </div>

                <div class="apaf-neighborhood-wrapper">
                    <select id="apaf-neighborhood-select" name="apaf_neighborhood" style="width: 100%;" disabled>
                        <option value="">Bairro</option>
                    </select>
                </div>

                <a href="#" id="apaf-open-modal" class="apaf-advanced-link">Filtros Avançados</a>

                <button id="apaf-search-btn" class="apaf-search-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                    </svg>
                    Buscar
                </button>
            </div>

            <!-- UI PART B: THE ADVANCED MODAL -->
            <div id="apaf-modal" class="apaf-modal">
                <div class="apaf-modal-overlay"></div>
                <div class="apaf-modal-content">
                    <button id="apaf-close-modal" class="apaf-close-modal">&times;</button>

                    <!-- ROW 1: ZONE & PRICE -->
                    <div class="apaf-row-1">
                        <div class="apaf-col-zone">
                            <label for="apaf-zone">Zona</label>
                            <select id="apaf-zone" name="apaf_zone">
                                <option value="urbana">Urbana</option>
                                <option value="rural">Rural</option>
                            </select>
                        </div>
                        <div class="apaf-col-price">
                            <label>Faixa de Preço</label>
                            <div id="apaf-price-slider"></div>
                            <div class="apaf-price-inputs">
                                <input type="text" id="apaf-price-min" placeholder="R$ Min">
                                <span>-</span>
                                <input type="text" id="apaf-price-max" placeholder="R$ Max">
                            </div>
                        </div>
                    </div>

                    <!-- ROW 2: PROPERTY TYPE -->
                    <div class="apaf-row-2">
                        <label>Tipo de Imóvel</label>
                        <div class="apaf-checkbox-grid">
                            <label><input type="checkbox" name="tipo_imovel[]" value="casa"> Casa</label>
                            <label><input type="checkbox" name="tipo_imovel[]" value="apartamento"> Apartamento</label>
                            <label><input type="checkbox" name="tipo_imovel[]" value="terreno"> Terreno</label>
                            <label><input type="checkbox" name="tipo_imovel[]" value="comercial"> Comercial</label>
                            <label><input type="checkbox" name="tipo_imovel[]" value="sitio"> Sítio</label>
                            <label><input type="checkbox" name="tipo_imovel[]" value="chacara"> Chácara</label>
                        </div>
                    </div>

                    <!-- ROW 3: NUMERIC SPECS -->
                    <div class="apaf-row-3">
                        <!-- Column 1: Bedrooms -->
                        <div class="apaf-spec-col">
                            <label>Quartos</label>
                            <div class="apaf-num-buttons" data-target="bedrooms">
                                <button type="button" data-value="1">1</button>
                                <button type="button" data-value="2">2</button>
                                <button type="button" data-value="3">3</button>
                                <button type="button" data-value="4+">4+</button>
                                <input type="hidden" name="apaf_bedrooms" id="apaf_bedrooms">
                            </div>
                        </div>
                        <!-- Column 2: Bathrooms -->
                        <div class="apaf-spec-col">
                            <label>Banheiros</label>
                            <div class="apaf-num-buttons" data-target="bathrooms">
                                <button type="button" data-value="1">1</button>
                                <button type="button" data-value="2">2</button>
                                <button type="button" data-value="3">3</button>
                                <button type="button" data-value="4+">4+</button>
                                <input type="hidden" name="apaf_bathrooms" id="apaf_bathrooms">
                            </div>
                        </div>
                        <!-- Column 3: Garages -->
                        <div class="apaf-spec-col">
                            <label>Vagas</label>
                            <div class="apaf-num-buttons" data-target="garages">
                                <button type="button" data-value="1">1</button>
                                <button type="button" data-value="2">2</button>
                                <button type="button" data-value="3">3</button>
                                <button type="button" data-value="4+">4+</button>
                                <input type="hidden" name="apaf_garages" id="apaf_garages">
                            </div>
                        </div>
                    </div>

                    <!-- ROW 4: FINANCING & FOOTER -->
                    <div class="apaf-row-4">
                        <label class="apaf-financing">
                            <input type="checkbox" name="apaf_financing" value="1">
                            Aceita Financiamento
                        </label>
                        <button id="apaf-apply-filters" class="apaf-apply-btn">APLICAR FILTROS</button>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function ajax_get_neighborhoods() {
        // Verify nonce
        // check_ajax_referer( 'apaf_nonce', 'nonce' ); // Commented out for simulation simplicity, but good practice

        $city = isset( $_POST['city'] ) ? sanitize_text_field( $_POST['city'] ) : '';

        // Mock data logic
        $neighborhoods = array();
        if ( $city === 'city1' ) {
            $neighborhoods = array(
                'bairro1' => 'Centro',
                'bairro2' => 'Jardim das Flores',
            );
        } elseif ( $city === 'city2' ) {
            $neighborhoods = array(
                'bairro3' => 'Vila Nova',
                'bairro4' => 'Zona Sul',
            );
        }

        wp_send_json_success( $neighborhoods );
    }
}

new Advanced_Pods_Filter();
