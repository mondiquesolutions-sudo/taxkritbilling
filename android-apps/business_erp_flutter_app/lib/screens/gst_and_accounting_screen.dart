import 'package:flutter/material.dart';
import '../services/erp_api_service.dart';

class GstAndAccountingScreen extends StatefulWidget {
  const GstAndAccountingScreen({super.key});

  @override
  State<GstAndAccountingScreen> createState() => _GstAndAccountingScreenState();
}

class _GstAndAccountingScreenState extends State<GstAndAccountingScreen> {
  String _activeTab = 'gstr3b';
  Map<String, dynamic> _gstData = {};
  Map<String, dynamic> _accData = {};
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadAllReports();
  }

  Future<void> _loadAllReports() async {
    setState(() => _loading = true);
    try {
      final gst = await ErpMobileApiService.getGstReports('2026-01-01', '2026-12-31');
      final acc = await ErpMobileApiService.getAccountingReports('2026-01-01', '2026-12-31');
      setState(() {
        _gstData = gst;
        _accData = acc;
      });
    } catch (_) {} finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final gstr3b = _gstData['gstr3b'] ?? {};
    final gstr1 = _gstData['gstr1'] ?? {};
    final gstr2 = _gstData['gstr2'] ?? {};
    final pnl = _accData['profit_and_loss'] ?? {};
    final bs = _accData['balance_sheet'] ?? {};
    final itemWise = (_accData['item_wise_report']?['items'] as List?) ?? [];

    return Column(
      children: [
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.all(10),
          child: Row(
            children: [
              _tabChip('gstr3b', 'GSTR-3B & ITC'),
              _tabChip('gstr1', 'GSTR-1 (Outward)'),
              _tabChip('gstr2', 'GSTR-2 (Inward ITC)'),
              _tabChip('pnl', 'Profit & Loss'),
              _tabChip('bs', 'Balance Sheet'),
              _tabChip('itemwise', 'Item-Wise Margin'),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _loadAllReports,
                  child: ListView(
                    padding: const EdgeInsets.all(14),
                    children: [
                      if (_activeTab == 'gstr3b') ...[
                        _sectionCard(
                          'Table 3.1: Outward Output GST Liability',
                          [
                            _kvRow('Net Taxable Value', '₹${gstr3b['table_3_1_outward_supplies']?['taxable_value'] ?? 0}'),
                            _kvRow('Output IGST', '₹${gstr3b['table_3_1_outward_supplies']?['igst'] ?? 0}'),
                            _kvRow('Output CGST', '₹${gstr3b['table_3_1_outward_supplies']?['cgst'] ?? 0}'),
                            _kvRow('Output SGST', '₹${gstr3b['table_3_1_outward_supplies']?['sgst'] ?? 0}'),
                            _kvRow('Total Output Tax', '₹${gstr3b['table_3_1_outward_supplies']?['total_tax'] ?? 0}', bold: true),
                          ],
                        ),
                        _sectionCard(
                          'Table 4: Eligible Input Tax Credit (ITC)',
                          [
                            _kvRow('Eligible ITC IGST', '₹${gstr3b['table_4_eligible_itc']?['igst'] ?? 0}'),
                            _kvRow('Eligible ITC CGST', '₹${gstr3b['table_4_eligible_itc']?['cgst'] ?? 0}'),
                            _kvRow('Eligible ITC SGST', '₹${gstr3b['table_4_eligible_itc']?['sgst'] ?? 0}'),
                            _kvRow('Total Eligible ITC', '₹${gstr3b['table_4_eligible_itc']?['total_itc'] ?? 0}', bold: true),
                          ],
                        ),
                        _sectionCard(
                          'Table 6.1: Net Cash GST Payable (Rule 88A Set-off)',
                          [
                            _kvRow('Cash Payable IGST', '₹${gstr3b['table_6_1_tax_payment_summary']?['cash_payable_igst'] ?? 0}'),
                            _kvRow('Cash Payable CGST', '₹${gstr3b['table_6_1_tax_payment_summary']?['cash_payable_cgst'] ?? 0}'),
                            _kvRow('Cash Payable SGST', '₹${gstr3b['table_6_1_tax_payment_summary']?['cash_payable_sgst'] ?? 0}'),
                            _kvRow(
                              'Net Tax Payable in Cash',
                              '₹${gstr3b['table_6_1_tax_payment_summary']?['total_net_cash_tax_payable'] ?? 0}',
                              bold: true,
                            ),
                          ],
                        ),
                      ],
                      if (_activeTab == 'gstr1') ...[
                        _sectionCard(
                          'GSTR-1 Outward Supplies Summary',
                          [
                            _kvRow('Total Invoices', '${gstr1['summary']?['total_invoices'] ?? 0}'),
                            _kvRow('Gross Taxable Sales', '₹${gstr1['summary']?['gross_taxable_sales'] ?? 0}'),
                            _kvRow('Less Sales Returns (CDNR)', '₹${gstr1['summary']?['less_returns_taxable'] ?? 0}'),
                            _kvRow('Net Outward GST Tax', '₹${gstr1['summary']?['net_total_tax'] ?? 0}', bold: true),
                          ],
                        ),
                      ],
                      if (_activeTab == 'gstr2') ...[
                        _sectionCard(
                          'GSTR-2 Inward Purchases & Input Credit',
                          [
                            _kvRow('Total Purchase Bills', '${gstr2['summary']?['total_purchase_bills'] ?? 0}'),
                            _kvRow('Taxable Purchases', '₹${gstr2['summary']?['total_taxable_purchases'] ?? 0}'),
                            _kvRow('Total Eligible ITC', '₹${gstr2['summary']?['total_eligible_itc'] ?? 0}', bold: true),
                          ],
                        ),
                      ],
                      if (_activeTab == 'pnl') ...[
                        _sectionCard(
                          'Profit & Loss Statement (Trading & P&L)',
                          [
                            _kvRow('Gross Sales Revenue', '₹${pnl['revenue']?['gross_sales_taxable'] ?? 0}'),
                            _kvRow('Less: Sales Returns', '- ₹${pnl['revenue']?['less_sales_returns'] ?? 0}'),
                            _kvRow('Net Sales Revenue', '₹${pnl['revenue']?['net_sales_revenue'] ?? 0}', bold: true),
                            _kvRow('Opening Stock Valuation', '₹${pnl['cost_of_goods_sold']?['opening_stock_valuation'] ?? 0}'),
                            _kvRow('Add: Net Purchases', '₹${pnl['cost_of_goods_sold']?['add_net_purchases'] ?? 0}'),
                            _kvRow('Less: Closing Stock Valuation', '- ₹${pnl['cost_of_goods_sold']?['less_closing_stock_val'] ?? 0}'),
                            _kvRow('Cost of Goods Sold (COGS)', '₹${pnl['cost_of_goods_sold']?['total_cogs'] ?? 0}', bold: true),
                            _kvRow('Gross Profit (${pnl['gross_margin_pct'] ?? 0}%)', '₹${pnl['gross_profit'] ?? 0}', bold: true),
                            _kvRow('Net Profit (${pnl['net_margin_pct'] ?? 0}%)', '₹${pnl['net_profit'] ?? 0}', bold: true),
                          ],
                        ),
                      ],
                      if (_activeTab == 'bs') ...[
                        _sectionCard(
                          'Balance Sheet - Assets',
                          [
                            _kvRow('Cash & Bank Balances', '₹${bs['assets']?['current_assets']?['cash_and_bank_balances'] ?? 0}'),
                            _kvRow('Accounts Receivable (Debtors)', '₹${bs['assets']?['current_assets']?['sundry_debtors_receivable'] ?? 0}'),
                            _kvRow('Closing Inventory Valuation', '₹${bs['assets']?['current_assets']?['closing_inventory_valuation'] ?? 0}'),
                            _kvRow('GST Input Credit Receivable', '₹${bs['assets']?['current_assets']?['gst_input_tax_credit'] ?? 0}'),
                            _kvRow('Total Assets', '₹${bs['assets']?['total_assets'] ?? 0}', bold: true),
                          ],
                        ),
                        _sectionCard(
                          'Balance Sheet - Liabilities & Equity',
                          [
                            _kvRow('Accounts Payable (Creditors)', '₹${bs['liabilities_and_equity']?['current_liabilities']?['sundry_creditors_payable'] ?? 0}'),
                            _kvRow('Output GST Tax Payable', '₹${bs['liabilities_and_equity']?['current_liabilities']?['gst_output_tax_payable'] ?? 0}'),
                            _kvRow('Owner Capital & Surplus', '₹${bs['liabilities_and_equity']?['equity']?['total_equity'] ?? 0}'),
                            _kvRow('Total Liabilities & Equity', '₹${bs['liabilities_and_equity']?['total_liabilities_and_equity'] ?? 0}', bold: true),
                          ],
                        ),
                      ],
                      if (_activeTab == 'itemwise') ...[
                        ...itemWise.map((item) => Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                title: Text(item['product_name'] ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14)),
                                subtitle: Text(
                                  'HSN: ${item['hsn_sac_code']} • Sold: ${item['qty_sold']} • Purchased: ${item['qty_purchased']} • Stock: ${item['current_stock']}',
                                  style: const TextStyle(fontSize: 12),
                                ),
                                trailing: Column(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  crossAxisAlignment: CrossAxisAlignment.end,
                                  children: [
                                    Text('Sales: ₹${item['net_sales_amount']}', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                                    Text(
                                      'Profit: ₹${item['estimated_item_profit']}',
                                      style: TextStyle(fontSize: 11, color: Colors.green.shade700, fontWeight: FontWeight.bold),
                                    ),
                                  ],
                                ),
                              ),
                            )),
                      ],
                    ],
                  ),
                ),
        ),
      ],
    );
  }

  Widget _tabChip(String key, String label) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label, style: const TextStyle(fontSize: 12)),
        selected: _activeTab == key,
        onSelected: (_) => setState(() => _activeTab = key),
      ),
    );
  }

  Widget _sectionCard(String title, List<Widget> children) {
    return Card(
      margin: const EdgeInsets.only(bottom: 14),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
            const Divider(height: 18),
            ...children,
          ],
        ),
      ),
    );
  }

  Widget _kvRow(String k, String v, {bool bold = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(k, style: TextStyle(fontWeight: bold ? FontWeight.bold : FontWeight.normal, fontSize: 13)),
          Text(
            v,
            style: TextStyle(
              fontFamily: 'monospace',
              fontWeight: bold ? FontWeight.bold : FontWeight.w600,
              fontSize: 13,
            ),
          ),
        ],
      ),
    );
  }
}
