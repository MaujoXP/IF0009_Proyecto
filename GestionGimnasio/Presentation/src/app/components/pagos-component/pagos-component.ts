import { CurrencyPipe } from '@angular/common';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatIconModule } from '@angular/material/icon';

import { environment } from '../../../environments/environment';
import { MembresiaItem, PagoItem } from '../../shared/models/interfaces';
import { MembresiasService } from '../../shared/services/membresias.service';

const API_URL = `${environment.servidor}/pagos`;

@Component({
  selector: 'app-pagos-component',
  imports: [FormsModule, CurrencyPipe, MatIconModule],
  templateUrl: './pagos-component.html',
  styleUrl: './pagos-component.css',
})
export class PagosComponent implements OnInit {
  private readonly http = inject(HttpClient);
  private readonly srvMembresias = inject(MembresiasService);

  public readonly pagos = signal<PagoItem[]>([]);
  public readonly membresias = signal<MembresiaItem[]>([]);
  public readonly total = signal(0);
  public readonly offset = signal(0);
  public readonly limit = signal(8);
  public readonly cargando = signal(false);
  public readonly guardando = signal(false);
  public readonly mostrarForm = signal(false);
  public readonly mensaje = signal('');
  public readonly error = signal('');

  public filtroMetodo = '';
  public filtroEstado = '';

  public formPago = {
    membresia_id: 0,
    monto: 22000,
    metodo_pago: 'SINPE Móvil',
    referencia: '',
    notas: '',
  };

  public readonly paginaActual = computed(() => Math.floor(this.offset() / this.limit()) + 1);
  public readonly totalPaginas = computed(() =>
    Math.max(1, Math.ceil(this.total() / this.limit()))
  );

  ngOnInit(): void {
    this.cargar();
    this.srvMembresias.getAll().subscribe({ next: (r) => this.membresias.set(r.data ?? []) });
  }

  public cargar(): void {
    this.cargando.set(true);
    this.error.set('');
    let params = new HttpParams();
    if (this.filtroMetodo) {
      params = params.set('metodo_pago', this.filtroMetodo);
    }
    if (this.filtroEstado) {
      params = params.set('estado', this.filtroEstado);
    }

    this.http
      .get<{ data: PagoItem[]; pagination: { total: number } }>(
        `${API_URL}/filter/${this.offset()}/${this.limit()}`,
        { params }
      )
      .subscribe({
        next: (res) => {
          this.pagos.set(res.data ?? []);
          this.total.set(res.pagination?.total ?? 0);
          this.cargando.set(false);
        },
        error: () => {
          this.error.set('No se pudo cargar el historial de pagos.');
          this.cargando.set(false);
        },
      });
  }

  public buscar(): void {
    this.offset.set(0);
    this.cargar();
  }

  public cambiarPagina(delta: number): void {
    const nuevoOffset = this.offset() + delta * this.limit();
    if (nuevoOffset < 0 || nuevoOffset >= this.total()) {
      return;
    }
    this.offset.set(nuevoOffset);
    this.cargar();
  }

  public registrarPago(): void {
    if (!this.formPago.membresia_id || this.formPago.monto <= 0) {
      this.error.set('Selecciona una membresía y un monto mayor a cero.');
      return;
    }
    this.guardando.set(true);
    this.error.set('');
    this.mensaje.set('');

    this.http
      .post(API_URL, {
        membresia_id: Number(this.formPago.membresia_id),
        monto: Number(this.formPago.monto),
        metodo_pago: this.formPago.metodo_pago,
        referencia: this.formPago.referencia.trim() || undefined,
        notas: this.formPago.notas.trim() || undefined,
      })
      .subscribe({
        next: () => {
          this.guardando.set(false);
          this.mostrarForm.set(false);
          this.mensaje.set('Pago registrado correctamente.');
          this.cargar();
        },
        error: (err) => {
          this.guardando.set(false);
          this.error.set(err?.error?.error ?? 'No se pudo registrar el pago.');
        },
      });
  }

  public anular(pago: PagoItem): void {
    if (!confirm(`¿Deseas anular el pago #${pago.id} por ₡${pago.monto}?`)) {
      return;
    }
    this.http.patch(`${API_URL}/anular/${pago.id}`, {}).subscribe({
      next: () => {
        this.mensaje.set('Pago anulado.');
        this.cargar();
      },
      error: (err) => this.error.set(err?.error?.error ?? 'No se pudo anular el pago.'),
    });
  }
}