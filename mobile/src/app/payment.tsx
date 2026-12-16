
import { useEffect, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  Alert,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import { useLocalSearchParams, useRouter } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_BASE_URL } from '../constants/api';

const COLORS = {
  primary: '#6738D3',
  primaryLight: '#F3EEFF',
  background: '#F7F7FB',
  white: '#FFFFFF',
  text: '#25233A',
  secondary: '#888888',
  border: '#E5E2EC',
  green: '#21864B',
  greenLight: '#E5F8ED',
  yellow: '#B77900',
  yellowLight: '#FFF3D9',
  red: '#D33',
  redLight: '#FFE8E8',
};

type PaymentData = {
  payment_id?: number;
  booking_id: number;
  booking_code: string;
  payment_reference: string;
  payment_method: string;
  amount: number;
  status: string;
  expired_at: string;
};

/**
 * Membaca waktu dari backend.
 *
 * Backend menggunakan UTC.
 * Contoh:
 * 2026-12-16 13:23:42
 *
 * Waktu tersebut harus dibaca sebagai UTC,
 * bukan sebagai waktu lokal HP.
 */
const parseBackendDate = (value: string) => {
  if (!value) return null;

  const hasTimezone =
    value.endsWith('Z') ||
    /[+-]\d{2}:\d{2}$/.test(value);

  const normalizedValue = hasTimezone
    ? value
    : value.replace(' ', 'T') + 'Z';

  const date = new Date(normalizedValue);

  if (Number.isNaN(date.getTime())) {
    return null;
  }

  return date;
};

export default function PaymentScreen() {
  const router = useRouter();

  const params = useLocalSearchParams<{
    bookingId: string;
    bookingCode: string;
    eventName: string;
    ticketName: string;
    quantity: string;
    totalAmount: string;
    expiredAt: string;
  }>();

  const bookingId = Number(params.bookingId);
  const bookingCode = params.bookingCode || '-';
  const eventName = params.eventName || '-';
  const ticketName = params.ticketName || '-';
  const quantity = Number(params.quantity || 1);
  const totalAmount = Number(params.totalAmount || 0);
  const expiredAt = params.expiredAt || '';

  const [paymentMethod, setPaymentMethod] = useState<
    'bank_transfer' | 'e_wallet'
  >('bank_transfer');

  const [payment, setPayment] = useState<PaymentData | null>(null);

  const [creating, setCreating] = useState(false);
  const [simulating, setSimulating] = useState(false);

  // Countdown dalam detik.
  const [remainingSeconds, setRemainingSeconds] = useState<
    number | null
  >(null);

  // Gunakan expired_at dari respons pembayaran jika tersedia.
  const activeExpiredAt = payment?.expired_at || expiredAt;

  // ========================================
  // COUNTDOWN
  // ========================================

  useEffect(() => {
    const targetDate = parseBackendDate(activeExpiredAt);

    if (!targetDate) {
      setRemainingSeconds(null);
      return;
    }

    const targetTime = targetDate.getTime();

    const updateCountdown = () => {
      const now = Date.now();

      const difference = Math.max(
        0,
        Math.floor((targetTime - now) / 1000)
      );

      setRemainingSeconds(difference);
    };

    updateCountdown();

    const interval = setInterval(() => {
      updateCountdown();
    }, 1000);

    return () => clearInterval(interval);
  }, [activeExpiredAt]);

  const isExpired =
    remainingSeconds !== null && remainingSeconds <= 0;

  // ========================================
  // FORMAT COUNTDOWN
  // ========================================

  const formatCountdown = (seconds: number | null) => {
    if (seconds === null) return '--:--';

    const minutes = Math.floor(seconds / 60);
    const remaining = seconds % 60;

    return `${String(minutes).padStart(2, '0')}:${String(
      remaining
    ).padStart(2, '0')}`;
  };

  // ========================================
  // FORMAT PRICE
  // ========================================

  const formatPrice = (value: number) => {
    return 'Rp' + Number(value || 0).toLocaleString('id-ID');
  };

  // ========================================
  // FORMAT DATE WIB
  // ========================================

  const formatDate = (value: string) => {
    const date = parseBackendDate(value);

    if (!date) return '-';

    return date.toLocaleString('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      timeZone: 'Asia/Jakarta',
    });
  };

  // ========================================
  // PAYMENT METHOD LABEL
  // ========================================

  const getPaymentMethodLabel = (method: string) => {
    if (method === 'bank_transfer') return 'Bank Transfer';
    if (method === 'e_wallet') return 'E-Wallet';

    return method;
  };

  // ========================================
  // GET TOKEN
  // ========================================

  const getToken = async () => {
    const token = await AsyncStorage.getItem('authToken');

    if (!token) {
      Alert.alert(
        'Login Diperlukan',
        'Silakan login terlebih dahulu.'
      );

      router.replace('/auth/masuk' as any);

      return null;
    }

    return token;
  };

  // ========================================
  // CREATE PAYMENT
  // ========================================

  const handleCreatePayment = async () => {
    if (!bookingId || !Number.isFinite(bookingId)) {
      Alert.alert(
        'Data Tidak Lengkap',
        'ID booking tidak ditemukan. Silakan ulangi proses pemesanan.'
      );

      return;
    }

    if (payment || creating) return;

    if (isExpired) {
      Alert.alert(
        'Waktu Pembayaran Habis',
        'Masa pembayaran booking ini telah berakhir. Silakan buat booking baru.'
      );

      return;
    }

    try {
      setCreating(true);

      const token = await getToken();

      if (!token) return;

      const response = await fetch(
        `${API_BASE_URL}/api/v1/customer/bookings/${bookingId}/payment`,
        {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({
            payment_method: paymentMethod,
          }),
        }
      );

      const result = await response.json();

      if (!response.ok) {
        throw new Error(
          result.message || 'Gagal membuat pembayaran.'
        );
      }

      const data = result.data;

      setPayment({
        ...data,
        booking_id: data.booking_id || bookingId,
        booking_code: data.booking_code || bookingCode,
        payment_reference: data.payment_reference,
        payment_method: data.payment_method || paymentMethod,
        amount: Number(data.amount || totalAmount),
        status: data.status || 'pending',
        expired_at: data.expired_at || expiredAt,
      });
    } catch (error: any) {
      console.error('Create Payment Error:', error);

      Alert.alert(
        'Gagal Membuat Pembayaran',
        error.message || 'Terjadi kesalahan.'
      );
    } finally {
      setCreating(false);
    }
  };

  // ========================================
  // SIMULATE PAYMENT
  // ========================================

  const handleSimulatePayment = async () => {
    if (!payment || simulating) return;

    if (isExpired) {
      Alert.alert(
        'Waktu Pembayaran Habis',
        'Booking sudah melewati batas pembayaran.'
      );

      return;
    }

    Alert.alert(
      'Konfirmasi Pembayaran',
      'Apakah kamu yakin ingin menyimulasikan pembayaran berhasil?',
      [
        {
          text: 'Batal',
          style: 'cancel',
        },
        {
          text: 'Ya, Bayar',
          onPress: async () => {
            try {
              setSimulating(true);

              const token = await getToken();

              if (!token) return;

              const response = await fetch(
                `${API_BASE_URL}/api/v1/customer/bookings/${bookingId}/payment/simulate-success`,
                {
                  method: 'POST',
                  headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${token}`,
                  },
                }
              );

              const result = await response.json();

              if (!response.ok) {
                throw new Error(
                  result.message || 'Simulasi pembayaran gagal.'
                );
              }

              Alert.alert(
                'Pembayaran Berhasil!',
                'Pembayaran berhasil dikonfirmasi. E-ticket kamu sudah diterbitkan.',
                [
                  {
                    text: 'Lihat E-Ticket',
                    onPress: () => {
                      router.dismissAll();

                      router.replace({
                        pathname: '/my-tickets',
                        params: {
                          bookingId: String(bookingId),
                        },
                      });
                    },
                  },
                ],
                { cancelable: false }
              );
            } catch (error: any) {
              console.error('Payment Simulation Error:', error);

              Alert.alert(
                'Pembayaran Gagal',
                error.message || 'Terjadi kesalahan.'
              );
            } finally {
              setSimulating(false);
            }
          },
        },
      ]
    );
  };

  // ========================================
  // INVALID BOOKING
  // ========================================

  if (!bookingId || !Number.isFinite(bookingId)) {
    return (
      <SafeAreaView style={styles.centerContainer}>
        <StatusBar style="dark" />

        <Text style={styles.errorTitle}>
          Booking Tidak Ditemukan
        </Text>

        <Text style={styles.errorText}>
          Informasi booking tidak tersedia. Silakan ulangi pemesanan.
        </Text>

        <Pressable
          style={styles.primaryButton}
          onPress={() => router.replace('/my-bookings')}
        >
          <Text style={styles.primaryButtonText}>
            My Bookings
          </Text>
        </Pressable>
      </SafeAreaView>
    );
  }

  // ========================================
  // RENDER
  // ========================================

  return (
    <SafeAreaView style={styles.container}>
      <StatusBar style="dark" />

      {/* HEADER */}

      <View style={styles.header}>
        <Pressable
          onPress={() => {
            if (router.canGoBack()) {
              router.back();
            } else {
              router.replace('/my-bookings');
            }
          }}
          style={styles.backButton}
        >
          <Text style={styles.backButtonText}>‹</Text>
        </Pressable>

        <Text style={styles.headerTitle}>
          Pembayaran
        </Text>

        <View style={{ width: 40 }} />
      </View>

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        {!payment ? (
          <>
            {/* BOOKING SUCCESS */}

            <View style={styles.successHeader}>
              <View style={styles.successIcon}>
                <Text style={styles.successIconText}>✓</Text>
              </View>

              <Text style={styles.successTitle}>
                Booking Berhasil!
              </Text>

              <Text style={styles.successDescription}>
                Pesanan tiket kamu berhasil dibuat.
                Silakan selesaikan pembayaran sebelum batas waktu berakhir.
              </Text>
            </View>

            {/* COUNTDOWN */}

            <View
              style={[
                styles.countdownCard,
                isExpired && styles.countdownCardExpired,
              ]}
            >
              <Text style={styles.countdownTitle}>
                {isExpired
                  ? 'Waktu Pembayaran Habis'
                  : 'Selesaikan Pembayaran Dalam'}
              </Text>

              <Text
                style={[
                  styles.countdownValue,
                  isExpired && styles.countdownValueExpired,
                ]}
              >
                {formatCountdown(remainingSeconds)}
              </Text>

              <Text style={styles.countdownDescription}>
                {isExpired
                  ? 'Masa pembayaran booking ini telah berakhir.'
                  : 'Batas waktu pembayaran adalah 15 menit sejak booking dibuat.'}
              </Text>
            </View>

            {/* BOOKING SUMMARY */}

            <View style={styles.summaryCard}>
              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Kode Booking
                </Text>

                <Text style={styles.summaryValue}>
                  {bookingCode}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Event
                </Text>

                <Text style={styles.summaryValue}>
                  {eventName}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Kategori Tiket
                </Text>

                <Text style={styles.summaryValue}>
                  {ticketName}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Jumlah Tiket
                </Text>

                <Text style={styles.summaryValue}>
                  {quantity} tiket
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Total Pembayaran
                </Text>

                <Text style={styles.amountValue}>
                  {formatPrice(totalAmount)}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Status
                </Text>

                <Text
                  style={[
                    styles.pendingText,
                    isExpired && styles.expiredText,
                  ]}
                >
                  {isExpired ? 'Expired' : 'Pending'}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Batas Pembayaran
                </Text>

                <Text style={styles.summaryValue}>
                  {formatDate(expiredAt)}
                </Text>
              </View>
            </View>

            {/* NOTICE */}

            <View style={styles.noticeCard}>
              <Text style={styles.noticeTitle}>
                Perhatian!
              </Text>

              <Text style={styles.noticeText}>
                Kuota tiket ditahan selama 15 menit.
                Jika pembayaran tidak diselesaikan sampai batas waktu,
                booking akan dinyatakan expired dan kuota dikembalikan.
              </Text>
            </View>

            {/* PAYMENT METHOD */}

            <View style={styles.methodSection}>
              <Text style={styles.sectionTitle}>
                Pilih Metode Pembayaran
              </Text>

              <Pressable
                style={[
                  styles.methodOption,
                  paymentMethod === 'bank_transfer' &&
                    styles.methodOptionSelected,
                ]}
                onPress={() => setPaymentMethod('bank_transfer')}
                disabled={isExpired}
              >
                <View style={styles.radioOuter}>
                  {paymentMethod === 'bank_transfer' && (
                    <View style={styles.radioInner} />
                  )}
                </View>

                <View style={styles.methodIcon}>
                  <Text style={styles.methodIconText}>▤</Text>
                </View>

                <Text style={styles.methodText}>
                  Bank Transfer
                </Text>
              </Pressable>

              <Pressable
                style={[
                  styles.methodOption,
                  paymentMethod === 'e_wallet' &&
                    styles.methodOptionSelected,
                ]}
                onPress={() => setPaymentMethod('e_wallet')}
                disabled={isExpired}
              >
                <View style={styles.radioOuter}>
                  {paymentMethod === 'e_wallet' && (
                    <View style={styles.radioInner} />
                  )}
                </View>

                <View style={styles.methodIcon}>
                  <Text style={styles.methodIconText}>▣</Text>
                </View>

                <Text style={styles.methodText}>
                  E-Wallet
                </Text>
              </Pressable>
            </View>

            {/* CREATE PAYMENT BUTTON */}

            <Pressable
              style={[
                styles.primaryButton,
                (creating || isExpired) && styles.buttonDisabled,
              ]}
              onPress={handleCreatePayment}
              disabled={creating || isExpired}
            >
              {creating ? (
                <ActivityIndicator color={COLORS.white} />
              ) : (
                <Text style={styles.primaryButtonText}>
                  {isExpired
                    ? 'Waktu Pembayaran Habis'
                    : 'Buat Pembayaran'}
                </Text>
              )}
            </Pressable>
          </>
        ) : (
          <>
            {/* PAYMENT CREATED */}

            <View style={styles.instructionBanner}>
              <Text style={styles.instructionBannerText}>
                Silakan lanjutkan simulasi pembayaran.
              </Text>
            </View>

            {/* COUNTDOWN */}

            <View
              style={[
                styles.countdownCard,
                isExpired && styles.countdownCardExpired,
              ]}
            >
              <Text style={styles.countdownTitle}>
                {isExpired
                  ? 'Waktu Pembayaran Habis'
                  : 'Selesaikan Pembayaran Dalam'}
              </Text>

              <Text
                style={[
                  styles.countdownValue,
                  isExpired && styles.countdownValueExpired,
                ]}
              >
                {formatCountdown(remainingSeconds)}
              </Text>

              <Text style={styles.countdownDescription}>
                {isExpired
                  ? 'Masa pembayaran booking ini telah berakhir.'
                  : 'Segera selesaikan pembayaran sebelum waktu habis.'}
              </Text>
            </View>

            {/* PAYMENT SUMMARY */}

            <View style={styles.summaryCard}>
              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Kode Booking
                </Text>

                <Text style={styles.summaryValue}>
                  {payment.booking_code}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Event
                </Text>

                <Text style={styles.summaryValue}>
                  {eventName}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  {ticketName} ({quantity}x)
                </Text>

                <Text style={styles.summaryValue}>
                  {formatPrice(payment.amount)}
                </Text>
              </View>

              <View style={styles.summaryDivider} />

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Total Pembayaran
                </Text>

                <Text style={styles.amountValue}>
                  {formatPrice(payment.amount)}
                </Text>
              </View>

              <View style={styles.summaryRow}>
                <Text style={styles.summaryLabel}>
                  Batas Pembayaran
                </Text>

                <Text style={styles.summaryValue}>
                  {formatDate(payment.expired_at)}
                </Text>
              </View>
            </View>

            {/* CONFIRMATION */}

            <Text style={styles.sectionTitle}>
              Konfirmasi Pembayaran
            </Text>

            <View style={styles.confirmationCard}>
              <Text style={styles.confirmationTitle}>
                Pembayaran berhasil dibuat.
              </Text>

              <Text style={styles.confirmationText}>
                Referensi: {payment.payment_reference}
              </Text>

              <Text style={styles.confirmationText}>
                Metode:{' '}
                <Text style={styles.confirmationBold}>
                  {getPaymentMethodLabel(payment.payment_method)}
                </Text>
              </Text>

              <Text style={styles.confirmationText}>
                Status:{' '}
                <Text style={styles.confirmationBold}>
                  Menunggu Pembayaran
                </Text>
              </Text>

              <Text style={styles.confirmationText}>
                Nominal:{' '}
                <Text style={styles.confirmationBold}>
                  {formatPrice(payment.amount)}
                </Text>
              </Text>
            </View>

            {/* SIMULATE PAYMENT */}

            <Pressable
              style={[
                styles.primaryButton,
                (simulating || isExpired) && styles.buttonDisabled,
              ]}
              onPress={handleSimulatePayment}
              disabled={simulating || isExpired}
            >
              {simulating ? (
                <ActivityIndicator color={COLORS.white} />
              ) : (
                <Text style={styles.primaryButtonText}>
                  {isExpired
                    ? 'Waktu Pembayaran Habis'
                    : 'Simulasikan Pembayaran Berhasil'}
                </Text>
              )}
            </Pressable>

            {/* SIMULATION NOTICE */}

            <View style={styles.simulationNotice}>
              <Text style={styles.simulationNoticeText}>
                Informasi: TicketIn menggunakan sistem simulasi
                pembayaran. Tombol simulasi hanya untuk pengujian
                proyek dan tidak memproses uang sungguhan.
              </Text>
            </View>
          </>
        )}

        <View style={{ height: 25 }} />
      </ScrollView>
    </SafeAreaView>
  );
}

// ========================================
// STYLES
// ========================================

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.background,
  },

  centerContainer: {
    flex: 1,
    backgroundColor: COLORS.background,
    justifyContent: 'center',
    alignItems: 'center',
    padding: 25,
  },

  header: {
    height: 58,
    backgroundColor: COLORS.white,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 18,
  },

  backButton: {
    width: 40,
    height: 40,
    justifyContent: 'center',
    alignItems: 'center',
  },

  backButtonText: {
    fontSize: 34,
    color: COLORS.text,
    lineHeight: 38,
  },

  headerTitle: {
    fontSize: 17,
    fontWeight: 'bold',
    color: COLORS.text,
  },

  scrollContent: {
    padding: 18,
  },

  successHeader: {
    alignItems: 'center',
    marginBottom: 23,
  },

  successIcon: {
    width: 55,
    height: 55,
    borderRadius: 30,
    backgroundColor: COLORS.greenLight,
    justifyContent: 'center',
    alignItems: 'center',
    marginBottom: 12,
  },

  successIconText: {
    color: COLORS.green,
    fontSize: 30,
    fontWeight: 'bold',
  },

  successTitle: {
    color: COLORS.green,
    fontSize: 23,
    fontWeight: 'bold',
    marginBottom: 9,
  },

  successDescription: {
    color: COLORS.secondary,
    fontSize: 13,
    textAlign: 'center',
    lineHeight: 21,
  },

  // COUNTDOWN

  countdownCard: {
    backgroundColor: COLORS.yellowLight,
    borderWidth: 1,
    borderColor: '#F0D69E',
    borderRadius: 12,
    padding: 20,
    alignItems: 'center',
    marginBottom: 18,
  },

  countdownCardExpired: {
    backgroundColor: COLORS.redLight,
    borderColor: '#F3B8B8',
  },

  countdownTitle: {
    color: COLORS.text,
    fontSize: 15,
    fontWeight: 'bold',
    textAlign: 'center',
  },

  countdownValue: {
    color: COLORS.yellow,
    fontSize: 38,
    fontWeight: 'bold',
    marginVertical: 8,
  },

  countdownValueExpired: {
    color: COLORS.red,
  },

  countdownDescription: {
    color: COLORS.secondary,
    fontSize: 12,
    textAlign: 'center',
    lineHeight: 19,
  },

  // SUMMARY

  summaryCard: {
    backgroundColor: '#F1F1F5',
    padding: 17,
    borderRadius: 12,
    marginBottom: 18,
  },

  summaryRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-start',
    marginVertical: 7,
    gap: 12,
  },

  summaryLabel: {
    color: '#777777',
    fontSize: 13,
    flex: 1,
  },

  summaryValue: {
    color: COLORS.text,
    fontSize: 12,
    fontWeight: 'bold',
    textAlign: 'right',
    flex: 1.5,
  },

  amountValue: {
    color: COLORS.primary,
    fontSize: 17,
    fontWeight: 'bold',
    textAlign: 'right',
    flex: 1.5,
  },

  pendingText: {
    color: COLORS.yellow,
    fontWeight: 'bold',
    fontSize: 13,
  },

  expiredText: {
    color: COLORS.red,
  },

  // NOTICE

  noticeCard: {
    backgroundColor: '#FFF6E5',
    borderRadius: 10,
    padding: 15,
    marginBottom: 23,
  },

  noticeTitle: {
    color: '#966000',
    fontSize: 13,
    fontWeight: 'bold',
    textAlign: 'center',
    marginBottom: 5,
  },

  noticeText: {
    color: '#966000',
    fontSize: 12,
    lineHeight: 19,
    textAlign: 'center',
  },

  // PAYMENT METHOD

  methodSection: {
    marginBottom: 20,
  },

  sectionTitle: {
    fontSize: 17,
    color: COLORS.text,
    fontWeight: 'bold',
    marginBottom: 13,
  },

  methodOption: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: COLORS.white,
    borderWidth: 1,
    borderColor: '#D9D9D9',
    borderRadius: 10,
    padding: 14,
    marginBottom: 12,
  },

  methodOptionSelected: {
    borderWidth: 2,
    borderColor: COLORS.primary,
    backgroundColor: '#FBF9FF',
  },

  radioOuter: {
    width: 17,
    height: 17,
    borderRadius: 10,
    borderWidth: 1.5,
    borderColor: COLORS.primary,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 12,
  },

  radioInner: {
    width: 9,
    height: 9,
    borderRadius: 5,
    backgroundColor: COLORS.primary,
  },

  methodIcon: {
    width: 32,
    height: 32,
    backgroundColor: COLORS.primaryLight,
    borderRadius: 8,
    justifyContent: 'center',
    alignItems: 'center',
    marginRight: 10,
  },

  methodIconText: {
    color: COLORS.primary,
    fontSize: 17,
    fontWeight: 'bold',
  },

  methodText: {
    color: COLORS.text,
    fontSize: 14,
  },

  // BUTTON

  primaryButton: {
    backgroundColor: COLORS.primary,
    borderRadius: 9,
    paddingVertical: 15,
    paddingHorizontal: 15,
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: 48,
    marginBottom: 18,
  },

  primaryButtonText: {
    color: COLORS.white,
    fontSize: 14,
    fontWeight: 'bold',
    textAlign: 'center',
  },

  buttonDisabled: {
    opacity: 0.6,
  },

  // PAYMENT CONFIRMATION

  instructionBanner: {
    backgroundColor: COLORS.greenLight,
    padding: 15,
    borderRadius: 9,
    marginBottom: 17,
  },

  instructionBannerText: {
    color: COLORS.green,
    fontSize: 13,
  },

  summaryDivider: {
    height: 1,
    backgroundColor: '#D8D5DF',
    marginVertical: 8,
  },

  confirmationCard: {
    backgroundColor: COLORS.primaryLight,
    padding: 15,
    borderRadius: 9,
    marginBottom: 20,
  },

  confirmationTitle: {
    color: COLORS.primary,
    fontSize: 14,
    marginBottom: 8,
  },

  confirmationText: {
    color: COLORS.primary,
    fontSize: 13,
    lineHeight: 24,
  },

  confirmationBold: {
    fontWeight: 'bold',
  },

  simulationNotice: {
    backgroundColor: '#FFF6E5',
    padding: 13,
    borderRadius: 9,
    marginTop: 0,
  },

  simulationNoticeText: {
    color: '#966000',
    fontSize: 12,
    lineHeight: 19,
  },

  // ERROR

  errorTitle: {
    fontSize: 21,
    fontWeight: 'bold',
    color: COLORS.text,
    marginBottom: 10,
  },

  errorText: {
    fontSize: 13,
    color: COLORS.secondary,
    textAlign: 'center',
    marginBottom: 20,
  },
});
