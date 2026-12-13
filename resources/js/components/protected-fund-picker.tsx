import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { formatRupiah } from '@/lib/format';
import type { FundOption } from '@/types/finance';

interface Props {
    funds: FundOption[];
    accountId: string;
    amount: string;
    fundId: string;
    fundAmount: string;
    mode: 'expense' | 'transfer';
    onChange: (fundId: string, fundAmount: string) => void;
    error?: string;
}

export function ProtectedFundPicker({ funds, accountId, amount, fundId, fundAmount, mode, onChange, error }: Props) {
    const options = funds.filter((f) => (f.by_account[accountId] ?? 0) > 0);

    // Hanya tampil jika rekening asal memang menyimpan dana terlindungi
    if (!accountId || options.length === 0) {
        return null;
    }

    const selected = options.find((f) => f.id === fundId);
    const held = selected ? selected.by_account[accountId] : 0;

    function pick(id: string) {
        if (id === 'none') {
            onChange('', '');
            return;
        }

        const heldHere = options.find((f) => f.id === id)?.by_account[accountId] ?? 0;
        const wanted = Number(amount) || heldHere;
        onChange(id, String(Math.min(wanted, heldHere)));
    }

    return (
        <div className="grid gap-2 rounded-md border p-3">
            <Label>{mode === 'expense' ? 'Pakai Dana Aman (opsional)' : 'Ikut pindahkan Dana Aman (opsional)'}</Label>
            <p className="text-xs text-muted-foreground">
                {mode === 'expense'
                    ? 'Pilih bila pengeluaran ini diambil dari dana yang dilindungi.'
                    : 'Pilih agar proteksi ikut pindah ke rekening tujuan.'}
            </p>

            <Select value={fundId || 'none'} onValueChange={pick}>
                <SelectTrigger>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">Tidak</SelectItem>
                    {options.map((f) => (
                        <SelectItem key={f.id} value={f.id}>
                            {f.name} · {formatRupiah(f.by_account[accountId])}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>

            {selected && (
                <div className="grid gap-1">
                    <Input
                        inputMode="numeric"
                        value={fundAmount}
                        onChange={(e) => onChange(fundId, e.target.value.replace(/\D/g, ''))}
                        placeholder="Nominal dari dana"
                    />
                    <p className="text-xs text-muted-foreground">
                        Tersedia di dana ini: {formatRupiah(held)}
                        {fundAmount ? ` · diambil ${formatRupiah(Number(fundAmount))}` : ''}
                    </p>
                </div>
            )}

            {error && <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}