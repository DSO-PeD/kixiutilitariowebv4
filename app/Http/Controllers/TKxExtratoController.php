<?php

namespace App\Http\Controllers;

use App\Models\HelperModel;
use App\Models\TKxAgenciaModel;
use App\Models\TKxBancoContaModel;
use App\Models\TKxBancoModel;
use App\Models\TKxClProdutoModel;
use App\Models\TKxCodigoCaeModel;
use App\Models\TKxExtratoModel;
use App\Services\IziPayService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Carbon\Carbon;

class TKxExtratoController extends Controller
{

  public function viewExtrato(Request $request){
    $authenticatedUser = Auth::user();
    $resultagencia_user = TKxAgenciaModel::where('OfCodigo', '=', $authenticatedUser->UtAgencia)->first();

    $tipoDeBusca = $request->tipo;
    $tipoData = $request->input('tipo_data_input', 'aplicacao'); // <-- Captura o tipo de data selecionado (aplicacao ou desembolso)

    $hoje = date('Y-m-d');
    $DataInicio = date("Y-m-d 00:00:00", strtotime('-7 day', strtotime($hoje)));
    $DataFim = date("Y-m-d 23:59:00", strtotime($hoje));
    $TIPO = 0;
    $LOAN = "'DS/280891'";

    $Bases = "'" . $resultagencia_user->BasesOperacao . "'";
    $BasesOperacao = explode(',', $resultagencia_user->BasesOperacao);

    $NumeroRegistroTabela = $resultagencia_user->NumeroRegistroTabela;
    $dataFecho = date("Y-m-d", strtotime($resultagencia_user->DataFecho));
    $dataActual = date("Y-m-d", strtotime($hoje));

    $sistema_aberto = ($dataFecho != $dataActual);

    if ($tipoDeBusca == 1) {
        $DataInicio = date("Y-m-d 00:00:00", strtotime($request->data_inicio));
        $DataFim = date("Y-m-d 23:59:00", strtotime($request->data_fim));
        $TIPO = $tipoDeBusca;
    }

    if ($tipoDeBusca == 3) {
        $LOAN = "'" . $request->loan . "'";
        $TIPO = $tipoDeBusca;
    }

    if ($tipoDeBusca == 4) {
        $DataInicio = date("Y-m-d 00:00:00", strtotime($request->data_inicio_imput));
        $DataFim = date("Y-m-d 23:59:00", strtotime($request->data_fim_imput));

        if ($request->estado_input !== '28') {
            $ESTADO = $request->estado_input;
        }
        if ($request->agencia_imput !== 'T') {
            $Bases = "'" . $request->agencia_imput . "'";
        }

        $TIPO = $tipoDeBusca;
    }

    $totalProcessosDesembolsados =0;
    $totalDesembolsado = 0;

     // Métricas calculadas sobre os extratos retornados
    $total = 0;
    $totalMontante = 0;
    $totalProcessosDesembolsados = 0;
    $totalDesembolsado =0;

    // Consulta condicional com base no tipo de data selecionado
    if ($tipoData === 'desembolso') {

        $extratos = collect(TKxExtratoModel::getExtratosPorDataDesembolso($Bases, $DataInicio, $DataFim, $NumeroRegistroTabela, $TIPO, $LOAN));
        $totalDesembolsado = $extratos->sum('ValorTotalCredito');

        $totalProcessosDesembolsados = $extratos->count();

         $extratosResumoAplicacao = collect(TKxExtratoModel::getExtratosPorDataRegistro($Bases, $DataInicio, $DataFim, $NumeroRegistroTabela, $TIPO, $LOAN));
          $totalMontante = $extratosResumoAplicacao->sum('ValorTotalCredito');
         $total = $extratosResumoAplicacao->count();


    } else {
        $extratos = collect(TKxExtratoModel::getExtratosPorDataRegistro($Bases, $DataInicio, $DataFim, $NumeroRegistroTabela, $TIPO, $LOAN));
        $totalMontante = $extratos->sum('ValorTotalCredito');
        $total = $extratos->count();

        //dd($DataInicio, $DataFim,$totalMontante, $total,$NumeroRegistroTabela, $TIPO);

        $extratosResumoDesembolso = collect(TKxExtratoModel::getExtratosPorDataDesembolso($Bases, $DataInicio, $DataFim, $NumeroRegistroTabela, $TIPO, $LOAN));
        $totalDesembolsado = $extratosResumoDesembolso->sum('ValorTotalCredito');
        $totalProcessosDesembolsados = $extratosResumoDesembolso->count();

        //dd($DataInicio, $DataFim,$totalProcessosDesembolsados, $totalDesembolsado,$NumeroRegistroTabela, $TIPO);
    }

    $DataInicioFormatada = Carbon::parse($DataInicio)->format('d/m/Y');
    $DataFimFormatada = Carbon::parse($DataFim)->format('d/m/Y');

    $lista_produtos = TKxClProdutoModel::getProdutosDesembolsos();
    $lista_banco = TKxBancoModel::getBancos();
    $lista_bancos_contas = TKxBancoContaModel::getBancosContas();
    $lista_actividade_economica = TKxCodigoCaeModel::getActividadeEconomica();
    $lista_grupo_actividade_economica = TKxCodigoCaeModel::getGrupoActividadeEconomica();

    $BasesOperacaoAgencias = TKxAgenciaModel::whereIn('OfIdentificador', $BasesOperacao)->get();
    $lista_nes_grupo = TKxExtratoModel::getNecesidadesGrupo();
    $lista_nes_tipo = TKxExtratoModel::getNecesidadesTipo();

        $extrato_list = $extratos->map(function ($item) {
            return [
                'Num' => $item->Num,
                'CiFecha' => $item->CiFecha,
                'UtCodigo' => $item->UtCodigo,
                'OficialCredito' => $item->OficialCredito,
                'Lnr' => $item->Lnr,
                'Cliente' => $item->Cliente,
                'Produto' => $item->Produto,
                'ValorCreditoNoContrato' => $item->ValorCreditoNoContrato,
                'PercColateral' => $item->PercColateral,
                'ValorDoColateral' => $item->ValorDoColateral,
                'PercColateralDeduzido' => $item->PercColateralDeduzido,
                'ValorDoColateralDeduzido' => $item->ValorDoColateralDeduzido,
                'ValorDoCredito' => $item->ValorDoCredito,
                'ValorTotalCredito' => $item->ValorTotalCredito,
                'TaxaProcessamento' => $item->TaxaProcessamento,
                'TXAProcePercenta' => $item->TXAProcePercenta,
                'TXAProcePercentaValor' => $item->TXAProcePercentaValor,
                'ValorIVATaxaProcessamento' => $item->ValorIVATaxaProcessamento,
                'TaxaProcessamentoAnte' => $item->TaxaProcessamentoAnte,
                'TXAProcePercentaAnte' => $item->TXAProcePercentaAnte,
                'TXAProcePercentaValorAnte' => $item->TXAProcePercentaValorAnte,
                'ValorIVATaxaProcessamentoAnte' => $item->ValorIVATaxaProcessamentoAnte,
                'TXAProceAnteBuReferencia' => $item->TXAProceAnteBuReferencia,
                'TXAProceAnteBuBanco' => $item->TXAProceAnteBuBanco,
                'TXAProceAnteBuNumeroConta' => $item->TXAProceAnteBuNumeroConta,
                'TXAProceAnteBuMontante' => $item->TXAProceAnteBuMontante,
                'TaxaImprevisto' => $item->TaxaImprevisto,
                'TXAImprePercenta' => $item->TXAImprePercenta,
                'TXAImprePercentaValor' => $item->TXAImprePercentaValor,
                'ValorIVATaxaImprevisto' => $item->ValorIVATaxaImprevisto,
                'TXAImpreBuBanco' => $item->TXAImpreBuBanco,
                'TXAImpreBuNumeroConta' => $item->TXAImpreBuNumeroConta,
                'TXAImpreBuMontante' => $item->TXAImpreBuMontante,
                'TXAImpreBuData' => $item->TXAImpreBuData,
                'ValorAKZTaxaDeConfirmacao' => $item->ValorAKZTaxaDeConfirmacao,
                'DataRetiradaTaxaDeConfirmacao' => $item->DataRetiradaTaxaDeConfirmacao,
                'ValorIVATaxaConfirmacao' => $item->ValorIVATaxaConfirmacao,
                'DescricaoActividadeEconomica' => $item->DescricaoActividadeEconomica,
                'CodigoAtividade' => $item->CodigoAtividade,
                'Sector' => $item->Sector,
                'Magnitude' => $item->Magnitude,
                'RendaMensal' => $item->RendaMensal,
                'ValorPrimeiraPrestacao' => $item->ValorPrimeiraPrestacao,
                'ppe' => $item->ppe,
                'Eliminado' => $item->Eliminado,
                'BaseOperacao' => $item->BaseOperacao,
                'referenciapagamento' => $item->referenciapagamento,
                'RefPgtActivo' => $item->RefPgtActivo,
                'Telefone' => $item->Telefone,
                'DataDesembolso' => $item->DataDesembolso
            ];
        });

        return Inertia::render('Extratos', [
            'lista_extrato' => $extrato_list,
            'filters' => [
                'search' => $request->input('search_input', ''),
                'lnr' => $request->input('lnr_imput', ''),
                'estado' => $request->input('estado_input', 28),
                'agencia' => $request->input('agencia_imput', 'T'),
                'data_inicio' => $request->input('data_inicio_imput', ''),
                'data_fim' => $request->input('data_fim_imput', ''),
                'tipo_data' => $tipoData
            ],
            'BasesOperacao' => explode(',', $resultagencia_user->BasesOperacao),
            'agencia' => session('Agencia'),
            'produtosextratos' => $lista_produtos,
            'lista_banco' => $lista_banco,
            'lista_bancos_contas' => $lista_bancos_contas,
            'lista_actividade_economica' => $lista_actividade_economica,
            'lista_grupo_actividade_economica' => $lista_grupo_actividade_economica,
            'sistema_aberto' => $sistema_aberto,
            'lista_nes_grupo' => $lista_nes_grupo,
            'lista_nes_tipo' => $lista_nes_tipo,
            'bases' => $BasesOperacaoAgencias,
            'total' => $total,
            'totalProcessosDesembolsados' => $totalProcessosDesembolsados,
            'montantetotal' => $totalMontante,
            'montantetotalDesembolso' => $totalDesembolsado,
            'dataInicioPeriodo' => $DataInicioFormatada, // Corrigido para a data de início real
            'dataFimPeriodo' => $DataFimFormatada,       // Corrigido para a data de fim real
        ]);
    }

    public function guardarDataExtrato(Request $request)
    {
        // Validação dos dados do formulário
        /* $validator = Validator::make($request->all(), [
             // ... outras validações ...
             'txtValorTPAnte' => 'required_if:txtPecentTPAnte,!=,null|numeric',
             'txtValorIVATPAnte' => 'required_if:txtPecentTPAnte,!=,null|numeric',
         ], [
             'required_if' => 'O campo :attribute é obrigatório quando a percentagem antecipada está preenchida',
             'numeric' => 'O campo :attribute deve ser um número válido'
         ]);

         if ($validator->fails()) {
             return redirect()->back()
                 ->withErrors($validator)
                 ->withInput();
         }*/


        DB::beginTransaction();

        try {
            $authenticatedUser = Auth::user();
            $resultagencia_user = TKxAgenciaModel::where('OfCodigo', '=', $request->selectBase)->first();

            if (!$resultagencia_user) {
                throw new \Exception("Agência não encontrada");
            }

            // Formatar loan number
            $siglabase = $resultagencia_user->OfIdentificador;
            $loan_number = "{$siglabase}/{$request->txtNumeroLoan}";

            // Verificar se extrato já existe
            if (TKxExtratoModel::verificarSeExtratoExiste($loan_number, $siglabase)) {
                return redirect()->back()
                    ->with('error', 'Já existe um cálculo com este Loan Number!');
            }

            // Tratar necessidades especiais
            $necessidade = $this->tratarNecessidadesEspeciais($request);

            $tpaValorAnte = $this->formatDecimal($request->txtValorTPAnte) ?? 0;
            $tpaIvaAnte = $this->formatDecimal($request->txtValorIVATPAnte) ?? 0;

            $valor_borderoux_tp = 0;
            $valor_borderoux_tp = 0;
            $banco_tp = "";
            $conta_tp = "";
            $dataBorderoux_tp = "";
            $voucher_tp = "";

            $valor_borderoux_ti = 0;
            $valor_borderoux_ti = 0;
            $banco_ti = "";
            $conta_ti = "";
            $dataBorderoux_ti = "";
            $voucher_ti = "";

            //Dados das Taxas
            $tipo_tp_Ante = "Antecipado";
            $percent_tp_Ante = $request->txtPecentTPAnte;

            $valor_tpAnte = $request->txtValorTPAnte;

            if ($tipo_tp_Ante == 'Antecipado') {

                if ($valor_tpAnte == 0 || $percent_tp_Ante == '' || $percent_tp_Ante == null) {
                    $valor_borderoux_tp = 0;
                    $banco_tp = '';
                    $conta_tp = '';
                    $dataBorderoux_tp = '';
                    $voucher_tp = '';
                } else {

                    $valor_borderoux_tp = $request->txtMontanteBorderoux_TP;
                    $banco_tp = $request->selectBancoBorderoux_TP;
                    $conta_tp = $request->selectContaBancariaBorderoux_TP;
                    $dataBorderoux_tp = $request->dataBorderoux_TP;
                    $voucher_tp = $request->txtVoucherBorderou_TP;
                }
            }

            $tipo_ti = $request->TIPO_TI;

            if ($tipo_ti == 'Antecipado') {
                $valor_borderoux_ti = $request->txtMontanteBorderoux_TI;
                $banco_ti = $request->selectBancoBorderoux_TI;
                $conta_ti = $request->selectContaBancariaBorderoux_TI;
                $dataBorderoux_ti = $request->dataBorderoux_TI;
                $voucher_ti = $request->txtVoucherBorderou_TI;
            }
            // Fim dados das taxas

            //Calcular os valores de capital e juros mensais
            $capitalEJuros = HelperModel::getCapitalEJuros($this->formatDecimal($request->txtValorCreditoNoContrato), $request->txtMaturidade, $request->selectProduto["PercTaxaMensal"]);
            $valorCapital = $capitalEJuros['Capital'];
            $valorJuroMensal = $capitalEJuros['JuroMensal'];

            // Preparar dados para inserção
            $data = [
                'UtCodigo' => $authenticatedUser->UtCodigo,
                'CiFecha' => now(),
                'OficialCredito' => $request->txtOficialCredito,
                'Lnr' => $loan_number,
                'Cliente' => $request->txtNomeCliente,
                'Produto' => $request->selectProduto["PoAgrupado"],
                'ValorCreditoNoContrato' => $this->formatDecimal($request->txtValorCreditoNoContrato),
                'PercColateral' => $request->PecentCPD ?? 0,
                'ValorDoColateral' => $this->formatDecimal($request->txtValorColateralDepositado),
                'PercColateralDeduzido' => $request->txtPecentCDD ?? 0,
                'ValorDoColateralDeduzido' => $this->formatDecimal($request->txtValorColateralDeduzido),
                'ValorDoCredito' => $this->formatDecimal($request->txtValorCreditoNoContrato),
                'ValorTotalCredito' => $this->formatDecimal($request->txtFinalValorAReceber),
                'TaxaProcessamento' => 'PosAntecipado',
                'TXAProcePercenta' => $request->txtPecentTP,
                'TaxaProcessamentoAnte' => 'Antecipado',

                'TXAProcePercentaAnte' => $request->txtPecentTPAnte ?? 0,
                'TXAProcePercentaValorAnte' => $tpaValorAnte,
                'ValorIVATaxaProcessamentoAnte' => $tpaIvaAnte,
                'TXAProcePercentaValor' => $this->formatDecimal($request->txtValorTP),

                'ValorIVATaxaProcessamento' => $this->formatDecimal($request->txtValorIVATP),
                'TXAProceAnteBuReferencia' => $voucher_tp,
                'TXAProceAnteBuBanco' => $banco_tp,
                'TXAProceAnteBuNumeroConta' => $conta_tp,
                'TXAProceAnteBuMontante' => $this->formatDecimal($valor_borderoux_tp),
                'TXAProceAnteBuData' => $dataBorderoux_tp,
                'TaxaImprevisto' => $request->TIPO_TI,
                'TXAImprePercenta' => $request->txtPecentTI,
                'TXAImprePercentaValor' => $this->formatDecimal($request->txtValorTI),
                'ValorIVATaxaImprevisto' => $this->formatDecimal($request->txtValorIVATI),
                'TXAImpreAnteBuReferencia' => $voucher_ti,
                'TXAImpreBuBanco' => $banco_ti,
                'TXAImpreBuNumeroConta' => $conta_ti,
                'TXAImpreBuMontante' => $this->formatDecimal($valor_borderoux_ti),
                'TXAImpreBuData' => $dataBorderoux_ti,
                'ValorAKZTaxaDeConfirmacao' => $this->formatDecimal($request->txtValorTC),
                'DataRetiradaTaxaDeConfirmacao' => $request->data_tc,
                'ValorIVATaxaConfirmacao' => $this->formatDecimal($request->txtValorIVATC),
                'DescricaoActividadeEconomica' => $request->txtDecricaoAE,
                'CodigoAtividade' => $request->cbAE,
                'Sector' => $request->cbSector,
                'Magnitude' => $request->cbMagnitude,
                'RendaMensal' => $request->cbRendaMensal,
                'ValorPrimeiraPrestacao' => 0,
                'ppe' => $request->cbPPE,
                'NecessidadesEspeciais' => $necessidade,
                'Eliminado' => 0,
                'BaseOperacao' => $siglabase,
                'referenciapagamento' => $request->txtRefPagamento,
                'RefPgtActivo' => 0,
                'Telefone' => $request->txtTelefone,
                'Bilhete' => $request->txtBilhete,
                'TempoCredito' => $request->txtMaturidade,
                'TaxaMensal' => $request->selectProduto["PercTaxaMensal"],
                'ValorCapital' => $valorCapital,
                'ValorJuroMensal' => $valorJuroMensal
            ];

            // Garantir que nenhum campo obrigatório fique nulo
            $data = array_map(function ($value) {
                return $value === null ? 0 : $value;
            }, $data);

            // Inserir no banco de dados
            $insert = TKxExtratoModel::create($data);

            DB::commit();

            return Redirect::route('extratos')
                ->with('success', 'Dados guardados com sucesso!');

        } catch (\Exception $e) {
            DB::rollBack();

            return Redirect::back()
                ->with('error', 'Erro ao salvar: ' . $e->getMessage())
                ->withInput();
        }
    }

    protected function formatDecimal($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }

        // Remove todos os caracteres não numéricos exceto vírgula e ponto
        $cleaned = preg_replace('/[^\d,.-]/', '', $value);

        // Substitui vírgula por ponto se for usado como separador decimal
        if (strpos($cleaned, ',') !== false && strpos($cleaned, '.') !== false) {
            // Se tem ambos, assume que vírgula é separador decimal
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } elseif (strpos($cleaned, ',') !== false) {
            // Se só tem vírgula, substitui por ponto
            $cleaned = str_replace(',', '.', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0;
    }

    /**
     * Trata as informações de necessidades especiais
     */
    protected function tratarNecessidadesEspeciais($request)
    {
        if ($request->CNE == "Nao") {
            return "Cliente não tem necessidade especial";
        }

        $nes = $request->nes;
        $nes_desc = $request->txtDesc;

        $_nes_tipo = TKxExtratoModel::getNecesidadesTipoById($nes);

        if ($nes == 'OU04') {
            return $_nes_tipo[0]->codigotipones . "-" . $_nes_tipo[0]->descricaotipones . "(" . $nes_desc . ")";
        }

        return $_nes_tipo[0]->codigotipones . "-" . $_nes_tipo[0]->descricaotipones;
    }

    /**
     * Trata as informações de borderoux para taxas
     */

    public function criarReferencia(Request $request)
    {
        $validated = $request->validate([
            'numero' => 'required|string'
        ]);

        $numeroReferencia = $validated['numero'];

        $iziPayService = new IziPayService();

        try {
            $statusCode = $iziPayService->mainKxU($request->all());

            switch ($statusCode) {
                case 201:
                    $atualizado = TKxExtratoModel::where('referenciapagamento', $numeroReferencia)->update(['RefPgtActivo' => 1]);
                    return $this->handleSuccess($numeroReferencia);
                case 422:
                    $atualizado = TKxExtratoModel::where('referenciapagamento', $numeroReferencia)->update(['RefPgtActivo' => 1]);
                    return back()->with('error', "Referência {$numeroReferencia} já existe.");
                default:
                    return back()->with('error', 'Serviço de ativação de referência indisponível.');
            }
        } catch (\Exception $e) {
            Log::error('Erro ao criar referência', [
                'numero' => $numeroReferencia,
                'error' => $e->getMessage()
            ]);

            return back()->with('error', 'Erro interno do servidor.');
        }
    }

    private function handleSuccess(string $numeroReferencia)
    {
        $extrato = TKxExtratoModel::where('referenciapagamento', $numeroReferencia)->first();

        if (!$extrato) {
            Log::warning('Registro não encontrado para atualização', ['referencia' => $numeroReferencia]);
            return back()->with('error', 'Registro não encontrado.');
        }

        //Desabilitado por enquanto, não precisa notificar a activação da referência.
        /*if ($extrato->Telefone) {
            $mensagem = $this->construirMensagemSMS($numeroReferencia, $extrato->Lnr);
            $this->enviarNotificacaoSMS($extrato->Telefone, $mensagem);
        }*/

        return redirect()->back()->with('success', 'Referência ativada com sucesso!');
    }

    private function enviarNotificacaoSMS(string $telefone, string $mensagem): void
    {
        $accessKey = config('djanotifpgtref.callback_access_key');

        if (!$accessKey) {
            Log::error('Chave de acesso SMS não configurada');
            return;
        }

        try {
            $response = Http::withHeaders([
                'Access-Key' => $accessKey,
                'Content-Type' => 'application/json',
            ])->timeout(10)
                ->post('https://kixisms.kixicredito.com/api/enviarSMS', [
                    'contacto' => $telefone,
                    'mensagem' => $mensagem
                ]);

            if ($response->successful()) {
                Log::info('SMS enviado com sucesso', ['telefone' => $telefone]);
            } else {
                Log::warning('Erro ao enviar SMS', [
                    'telefone' => $telefone,
                    'status' => $response->status()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Falha no envio do SMS', [
                'telefone' => $telefone,
                'error' => $e->getMessage()
            ]);
        }
    }

    private function construirMensagemSMS(string $referencia, string $lnr): string
    {
        return "Parabéns já podes efectuar os seus pagamentos das suas prestações pela referência:\n"
            . "ENTIDADE: 00589\n"
            . "REFERÊNCIA: {$referencia}\n\n"
            . "Empréstimo número {$lnr}\n\n"
            . "KIXICREDITO\n"
            . "PARCEIRA NOS NEGÓCIOS";
    }

    public function carregaExtratosKP(Request $request)
    {
        $DataInicio = date("Y-m-d 00:00:00", strtotime($request->data_inicio));

        $extratos = TKxExtratoModel::whereDate('CiFecha', '>=', $DataInicio)->where('Eliminado', 0)->get();

        return response()->json($extratos);
    }

    public function finalizaraeliminacao(Request $request)
    {

        $hoje = date('d/m/Y');
        $Mensagem = "";
        $authenticatedUser = Auth::user();

        // Eliminação para utilizadores MASTERS cuidado
        if ($authenticatedUser->elimina_confirmado_exportado) {

            $ERASER = TKxExtratoModel::setEliminarExtratoMASTER($request->id);

            if ($ERASER) {
                return back()->with('success', 'Aplicação eliminado com  sucesso!');
            } else {
                return back()->with('error', 'Ups! algo aconteceu errado  ao eliminar esta aplicação, por favor cotactar o P&D');
            }

        } else {

            $updated = TKxExtratoModel::where('id', $request->id)
                ->update([
                    'Eliminado' => 1,
                    'EliminadoPor' => $authenticatedUser->UtCodigo,

                ]);

            if ($updated) {
                return back()->with('success', 'Aplicação eliminado com  sucesso!');
            } else {
                return back()->with('error', 'Ups! algo aconteceu errado  ao eliminar este Aplicação, por favor cotactar a DSO');
            }
        }
    }

    public function atualizarTelefone(Request $request)
    {

        $request->validate([
            'id' => 'required',
            'telefone' => 'required|string|size:9|regex:/^[0-9]+$/'
        ]);

        try {
            // Verifique se o registro existe
            $exists = DB::table('tkxextrato')->where('Num', $request->id)->exists();

            if (!$exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Extrato não encontrado.'
                ], 404);
            }

            // Atualize o telefone
            $updated = DB::table('tkxextrato')
                ->where('Num', $request->id)
                ->update(['Telefone' => $request->telefone]);

            if ($updated) {


                return back()->with('Telefone atualizado com sucesso.');
            } else {
                return back()->with('error', 'Ups! algo aconteceu errado  ao aleterar o Telefone, por favor cotactar a DSO');
            }

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar telefone: ' . $e->getMessage()
            ], 500);
        }
    }

    public function desembolsarCredito(Request $request)
    {

        $request->validate([
            'id' => 'required',
            'dataDesembolso' => 'required'
        ]);

        try {
            // Verifique se o registro existe
            $exists = DB::table('tkxextrato')->where('Num', $request->id)->exists();

            if (!$exists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Extrato não encontrado.'
                ], 404);
            }

            // Atualize o telefone
            $inserted = DB::table('tkxextrato')
                ->where('Num', $request->id)
                ->update(['DataDesembolso' => $request->dataDesembolso]);

            if ($inserted) {
                return back()->with('Desembolsado com sucesso.');
            } else {
                return back()->with('error', 'Ups! algo aconteceu errado  ao desembolsar, por favor cotactar a DSO');
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao desembolsar: ' . $e->getMessage()
            ], 500);
        }
    }
}
